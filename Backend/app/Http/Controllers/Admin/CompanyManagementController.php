<?php

namespace App\Http\Controllers\Admin;

use App\Filters\GeneralFilter;
use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\VerificationRequestsResource;
use App\Services\Admin\CompanyManagementService;
use Illuminate\Http\Request;

class CompanyManagementController extends Controller
{
    public function __construct(protected CompanyManagementService $service) {}

    public function verificationsRequests(Request $request)
    {
        try {
            $filters = new GeneralFilter($request);
            $requests = $this->service->getRequests($filters);
            return ResponseHelper::success('messages.success',VerificationRequestsResource::collection($requests)->resource);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.default_error', errors: $e->getMessage());
        }
    }
    
    public function verificationsRequest($id)
    {
        try {
            $requests = $this->service->getRequestForThisCompany($id);
            return ResponseHelper::success('messages.success',VerificationRequestsResource::make($requests));
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.default_error', errors: $e->getMessage());
        }
    }

    public function showVerificationDocuments($companyId)
    {
        try {
            $documents = $this->service->getDecryptedDocuments($companyId);
            return ResponseHelper::success('messages.verification_documents_fetched', $documents);
        } catch (\Throwable $e) {
            return ResponseHelper::error('messages.failed_to_fetch_documents', errors: $e->getMessage());
        }
    }

    public function acceptVerificationRequest($requestId)
    {
        try {
            $this->service->approveVerificationRequest($requestId);
            return ResponseHelper::success('messages.verification_accepted');
        } catch (\Throwable $e) {
            return ResponseHelper::error('messages.verification_accept_failed', errors: $e->getMessage());
        }
    }
}
