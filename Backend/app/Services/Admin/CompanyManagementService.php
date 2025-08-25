<?php

namespace App\Services\Admin;

use Exception;
use App\Traits\HasFiles;
use App\Enums\AccountStatus;
use App\Enums\RequestStatus;
use App\Filters\CompanyFilter;
use App\Filters\GeneralFilter;
use App\Models\ShippingCompany;
use App\Models\ShippingCompanyFile;
use App\Models\ShippingCompanyUser;
use App\Models\VerificationRequest;
use App\Notifications\Auth\AccountStatusChangedNotification;
use App\Notifications\Auth\VerificationRequestStatusNotification;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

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
    
    public function getDecryptedDocuments(int $fileId)
    {
        $file = ShippingCompanyFile::find($fileId);

        if (!Storage::exists($file->file_path)) {
            throw new \Exception('File not found at: ' . $file->file_path);
        }
    
        $encryptedContent = Storage::get($file->file_path);
    
        try {
            $decrypted = Crypt::decrypt($encryptedContent);
        } catch (\Exception $e) {
            throw new \Exception('Decryption failed: ' . $e->getMessage());
        }
    
        $extension = strtolower(pathinfo($file->file_path, PATHINFO_EXTENSION));
        $mime = match($extension) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'pdf' => 'application/pdf',
            default => 'application/octet-stream',
        };

        return Response::make($decrypted, 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="' . basename($file->file_path) . '"'
        ]);
    }

    public function approveVerificationRequest(int $companyId): void
    {
        DB::beginTransaction();

        try {
            $request = VerificationRequest::where('company_id' , $companyId)->with('shippingCompany.user')->latest()->first();
            if(!$request)
            {
                throw new ModelNotFoundException(__('messages.request_not_found'));
            }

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
            $company->update(['is_available' => true]);
           
            $company->user->notify(new VerificationRequestStatusNotification($company, 'company', RequestStatus::Accepted));

            DB::table('shipping_company_rejections')->where('shipping_company_id', $company->id)->delete();

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function rejectVerificationRequest(int $companyId, ?string $notes = null): void
    {
        DB::beginTransaction();
        try {
            $request = VerificationRequest::where('company_id' , $companyId)->with('shippingCompany.user')->latest()->first();

            if(!$request || !$request->shippingCompany)
            {
                throw new ModelNotFoundException(__('messages.request_not_found'));
            }

            if ($request->status !== RequestStatus::Pending->value) {
                throw new \DomainException(__('messages.invalid_verification_status'));
            }

            $request->update([
                'status' => RequestStatus::Rejected->value,
                'is_update' => true,
                'processed_at' => now(),
            ]);

            $company = $request->shippingCompany;
            $company->user->update(['account_status' => AccountStatus::PENDING->value]);

            $company->user->notify(new VerificationRequestStatusNotification($company, 'company', RequestStatus::Rejected));
            
            DB::table('shipping_company_rejections')->insert([
                'shipping_company_id' => $company->id,
                'notes' => $notes,
                'rejected_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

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
        $company = ShippingCompany::where('id' , $companyId)->with('user','files','branches','materials','verificationRequest')
        ->withCount(['shipments as orders_number', 'offers as offers_number'])->first();
        if(!$company)
        {
            throw new ModelNotFoundException(__('messages.factoy_not_found'));
        }
        return $company;
    }

    public function updateProfile(int $companyId , $request): ShippingCompany
    {
        DB::beginTransaction();
        try {
            $company = ShippingCompany::with(['user', 'materials'])->findOrFail($companyId);
            $userData = $request->userData();
            if (!empty($userData)) {
                if (isset($userData['password'])) {
                    $userData['password'] = Hash::make($userData['password']);
                }
                $company->user->update($userData);
            }
            $companyData = $request->companyData();

            if ($request->hasFile('company_image')) {
                $companyData['company_image'] = $request->file('company_image')->store('companies', 'public');
            }
            if ($request->hasFile('cover_image')) {
                $companyData['cover_image'] = $request->file('cover_image')->store('companies', 'public');
            }

            if (!empty($companyData)) {
                $company->update($companyData);
            }
            $materials = $request->companyMaterial();
            if (!empty($materials)) {
                $company->materials()->sync($materials);
            }

            DB::commit();
            return $company->load(['branches','materials','user','verificationRequest'])->loadCount([
                'shipments as orders_number','offers as offers_number']);

        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
    public function changeAccountStatus(array $data)
    {
        $user = ShippingCompanyUser::findOrFail($data['user_id']);

        if ($data['type_id'] == 1) {
            $user->update([
                'previous_account_status' => $user->account_status,
                'account_status' => AccountStatus::BLOCKED->value, 
            ]);

            if($user->manager_id === null){
                ShippingCompanyUser::where('manager_id' , $user->id)->update([
                    'previous_account_status' => DB::raw('account_status'),
                    'account_status' => AccountStatus::BLOCKED->value, 
                ]);
            }

        } elseif ($data['type_id'] == 2) {
            $duration = $data['duration'] ?? null;
            if (!$duration) {
                throw new Exception('Duration is required for temporary block.');
            }

            $user->update([
                'previous_account_status' => $user->account_status,
                'account_status' => AccountStatus::SUSPENDED->value,
                'blocked_until' => Carbon::now()->addDays((int)$duration),
            ]);

            $user->notify(new AccountStatusChangedNotification([
                'new_status' => 'Suspended',
                'message' => __('notifications.account_status_suspended', ['duration' => $duration])
            ]));
            
        } elseif ($data['type_id'] == 3) {
            $user->update([
                'previous_account_status' => $user->account_status,
                'account_status' => $user->previous_account_status,
                'blocked_until' =>null,
            ]);

            $user->notify(new AccountStatusChangedNotification([
                'new_status' => 'Active',
                'message' => __('notifications.account_status_reactivated')
            ]));
        }

        return $user;
    }
}