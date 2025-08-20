<?php

namespace App\Http\Controllers\Admin;

use App\Filters\CompanyFilter;
use App\Filters\GeneralFilter;
use App\Filters\OfferFilter;
use App\Filters\ShipmentsFilter;
use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\ShippingCompany\ChangeStatusRequest;
use App\Http\Requests\ShippingCompany\UpdateProfileRequest;
use App\Http\Resources\Admin\CompanyResource;
use App\Http\Resources\Admin\VerificationRequestsResource;
use App\Http\Resources\ShippingCompany\CompanyInfoResource;
use App\Http\Resources\ShippingCompany\ShipmentResource;
use App\Http\Resources\ShippingCompany\ShippingOfferResource;
use App\Http\Resources\ShippingCompany\UserResource;
use App\Services\Admin\CompanyManagementService;
use App\Services\ShippingCompany\ShipmentService;
use App\Services\ShippingCompany\ShippingOfferService;
use Exception;
use Illuminate\Http\Request;

class CompanyManagementController extends Controller
{
    public function __construct(protected CompanyManagementService $service , protected ShippingOfferService $offerService , protected ShipmentService $shipmentService) {}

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

    public function viewCompanyDocument($fileId)
    {
        return $this->service->getDecryptedDocuments($fileId);
    }

    public function acceptVerificationRequest($companyId)
    {
        try {
            $this->service->approveVerificationRequest($companyId);
            return ResponseHelper::success('messages.verification_accepted');
        } catch (\Throwable $e) {
            return ResponseHelper::error('messages.verification_accept_failed', errors: $e->getMessage());
        }
    }

    public function rejectVerificationRequest($requestId)
    {
        try {
            $notes = request()->input('notes');
            $this->service->rejectVerificationRequest($requestId, $notes);
            return ResponseHelper::success('messages.verification_rejected');
        } catch (\Throwable $e) {
            return ResponseHelper::error('messages.verification_reject_failed', errors: $e->getMessage());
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
            return ResponseHelper::success('messages.companies_fetched' , CompanyInfoResource::make($company));
        } catch (\Throwable $e) {
            return ResponseHelper::error('messages.companies_fetched', errors: $e->getMessage());
        }
    }

    public function updateCompanyProfile(int $companyId ,UpdateProfileRequest $request)
    {
        try {
            $company = $this->service->updateProfile($companyId , $request);
            return ResponseHelper::success('messages.companies_fetched' , CompanyInfoResource::make($company));
        } catch (Exception $e) {
            return ResponseHelper::error('messages.companies_fetched', errors: $e->getMessage());
        }

    }

    public function getCompanyOffers(Request $request ,int $companyId)
    {
        try{
            $filters = new OfferFilter($request);
            $offers = $this->offerService->getOffersForCompany($companyId , $filters);
            $offers->getCollection()->transform(function ($item) {
                return (new ShippingOfferResource($item))->additional(['withDetails' => true]);
            });
            
            return ResponseHelper::success('messages.success', $offers);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.default_error' , $e->getMessage());
        }
    }

    public function getCompanyOffer(int $companyId ,int $offerId)
    {
        try {
            $shippingOffer = $this->offerService->getOneOffer($companyId , $offerId);
            return ResponseHelper::success('messages.success', ShippingOfferResource::make($shippingOffer)->additional(['withDetails' => true]));
            
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.default_error', errors: $e->getMessage());
        }
    }

    public function getCompanyShipments(Request $request ,int $companyId)
    {
        try{
            $filters = new ShipmentsFilter($request);
            $shipments = $this->shipmentService->getAllForShippingCompany($companyId , $filters);            
            return ResponseHelper::success('messages.success', ShipmentResource::collection($shipments)->resource);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.default_error' , $e->getMessage());
        }
    }

    public function getCompanyShipment(int $companyId , int $shipmentId)
    {
        try{
            $shipments = $this->shipmentService->getOneForShippingCompany($shipmentId , $companyId);            
            return ResponseHelper::success('messages.success', ShipmentResource::make($shipments)->withDetails(true));
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.default_error' , $e->getMessage());
        }
    }

    public function changeStatus(ChangeStatusRequest $request)
    {
        try{
            $data = $this->service->changeAccountStatus($request->validated());
            return ResponseHelper::success('messages.success' , UserResource::make($data));

        }catch(Exception $e){
            return ResponseHelper::error('messages.default_error' , $e->getMessage());
        }
    }
}
