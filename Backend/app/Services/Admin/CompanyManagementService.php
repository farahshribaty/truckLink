<?php

namespace App\Services\Admin;

use App\Enums\AccountStatus;
use App\Enums\FileType;
use App\Enums\RequestStatus;
use App\Filters\CompanyFilter;
use App\Filters\GeneralFilter;
use App\Models\ShippingCompany;
use App\Models\ShippingCompanyFile;
use App\Models\VerificationRequest;
use App\Services\ShippingCompany\FileService;
use App\Traits\HasFiles;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

class CompanyManagementService
{
    use HasFiles;

    public function getRequests(GeneralFilter $filter)
    {
        $query = VerificationRequest::whereNotNull('company_id');
        return $filter->apply($query)->paginate($filter->perPage());
    }

    public function getRequestForThisCompany($companyId)
    {
        $request = VerificationRequest::where('company_id', $companyId)->with('shippingCompany.user')->first();
        if(!$request)
        {
            throw new ModelNotFoundException('not found');
        }
        return $request;
    }
    
    public function getDecryptedDocuments(int $companyId): array
    {
        $company = ShippingCompany::findOrFail($companyId);

        $files = ShippingCompanyFile::where('shipping_company_id', $company->id)
            ->whereIn('file_type', [FileType::Commercial_Register->value,FileType::License->value,])->get();

        return $files->map(function ($file) {
            return [
                'type'     => $file->file_type,
                'content'  => base64_encode($this->decryptFile($file->file_path)),
                'filename' => basename($file->file_path),
            ];
        })->toArray();
    }

    public function approveVerificationRequest(int $requestId): void
    {
        DB::beginTransaction();

        try {
            $request = VerificationRequest::where('id' , $requestId)->with('shippingCompany.user')->first();

            if ($request->status !== RequestStatus::Pending->value) {
                throw new \DomainException(__('messages.invalid_verification_status'));
            }

            $request->update([
                'status' => RequestStatus::Accepted->value,
                'is_update' => true,
                'processed_at' => now(),
            ]);

            $company = $request->shippingCompany;
            $company->user->update(['account_status' => AccountStatus::VERIFIED->value]);

            // Optional: event or notification
            // event(new VerificationApproved($request));

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function allCompanies(CompanyFilter $filter)
    {
        $companies = ShippingCompany::with('user','branches','files')->withCount(['shipments as shipments_number', 'offers as offers_number']);
        return $filter->apply($companies)->paginate($filter->perPage());
    }

    public function companyDetails(int $companyId)
    {
        $company = ShippingCompany::where('id' , $companyId)->with('user','files','branches','materials','verificationRequest','shipments','offers')->first();
        if(!$company)
        {
            throw new ModelNotFoundException(__('messages.factoy_not_found'));
        }
        return $company;
    }
}