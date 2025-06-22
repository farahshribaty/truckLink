<?php

namespace App\Http\Controllers\Admin;

use App\Filters\CompanyFilter;
use App\Filters\GeneralFilter;
use App\Filters\OfferFilter;
use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\CompanyResource;
use App\Http\Resources\Admin\VerificationRequestsResource;
use App\Http\Resources\ShippingCompany\CompanyInfoResource;
use App\Http\Resources\ShippingCompany\PublicCompanyProfileResource;
use App\Http\Resources\ShippingCompany\ShippingOfferResource;
use App\Services\Admin\CompanyManagementService;
use App\Services\ShippingCompany\ShippingOfferService;
use Exception;
use Illuminate\Http\Request;

class CompanyManagementController extends Controller
{
    public function __construct(protected CompanyManagementService $service , protected ShippingOfferService $offerService) {}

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

    public function getAllCompanies(Request $request)
    {
        try {
            $filters = new CompanyFilter($request);
            $companies = $this->service->allCompanies($filters);
            return ResponseHelper::success('messages.companies_fetched' , CompanyResource::collection($companies)->resource);
        } catch (\Throwable $e) {
            return ResponseHelper::error('messages.companies_fetched', errors: $e->getMessage());
        }
    }

    public function getCompanyDetails(int $companyId)
    {
        try {
            $company = $this->service->companyDetails($companyId);
            return ResponseHelper::success('messages.companies_fetched' , PublicCompanyProfileResource::make($company));
        } catch (\Throwable $e) {
            return ResponseHelper::error('messages.companies_fetched', errors: $e->getMessage());
        }
    }

    public function getAllOffers(Request $request ,int $companyId)
    {
        try{
            $filters = new OfferFilter($request);
            $offers = $this->offerService->getOffersForCompany($companyId , $filters);
            return ResponseHelper::success('messages.success', ShippingOfferResource::collection($offers)->resource);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.default_error' , $e->getMessage());
        }
    }
}
