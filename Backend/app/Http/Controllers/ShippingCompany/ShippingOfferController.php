<?php

namespace App\Http\Controllers\ShippingCompany;

use App\Filters\OfferFilter;
use Exception;
use Illuminate\Http\Request;
use App\Models\ShippingOffer;
use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Filters\ShipmentRequestFilter;
use App\Services\ShippingCompany\ShippingOfferService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use App\Http\Requests\ShippingCompany\ShippingOfferRequest;
use App\Http\Resources\ShippingCompany\ShippingOfferResource;
use App\Http\Resources\ShippingCompany\ShipmentRequestResource;

class ShippingOfferController extends Controller
{
    protected ShippingOfferService $service;

    public function __construct(ShippingOfferService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request)
    {
        try {
            $filters = new OfferFilter($request);
            $companyId = auth()->user()->shippingCompany->id;

            $offers = $this->service->getOffersForCompany($companyId, $filters);
            $offers->getCollection()->transform(function ($item) {
                return (new ShippingOfferResource($item))->additional(['withDetails' => true]);
            });
            
            return ResponseHelper::success('messages.success', $offers);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.default_error' , $e->getMessage());
        }
    }

    public function show($id)
    {
        try {
            $shippingOffer = ShippingOffer::find($id);
            if (!$shippingOffer) {
                return ResponseHelper::error('messages.offer_not_found', errors: 'Shipping offer not found.');
            }
            return ResponseHelper::success('messages.success', ShippingOfferResource::make($shippingOffer)->withDetails(true));
            
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.default_error', errors: $e->getMessage());
        }
    }


    public function store(ShippingOfferRequest $request)
    {
        try{
            $companyId = auth('shipping')->user()->shippingCompany->id;
            $offer = $this->service->create($request->validated() , $companyId);
            return ResponseHelper::success('messages.offer_created', new ShippingOfferResource($offer));
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.offer_creation_failed', errors: $e->getMessage());
        }
    
    }

    public function update(ShippingOfferRequest $request, $shippingOffer)
    {
        try {
            $companyId = auth()->user()->shippingCompany->id;
            $offer = $this->service->update($shippingOffer ,$companyId, $request->validated());
            
            return ResponseHelper::success('messages.offer_updated', new ShippingOfferResource($offer));
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.offer_update_failed' , errors: $e->getMessage());
        }
    }
    
    public function destroy(ShippingOffer $shippingOffer)
    {
        try {
            if ($shippingOffer->status !== 0) {
                return ResponseHelper::error('messages.offer_locked' , statusCode: 403);
            }

            $companyId = auth()->user()->shippingCompany->id;
            $this->service->delete($shippingOffer , $companyId);
            return ResponseHelper::success('messages.offer_deleted');
        } catch (ModelNotFoundException $e) {
            return ResponseHelper::error('messages.offer_not_found', errors: $e->getMessage() , statusCode: 404);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.default_error', errors: $e->getMessage(), statusCode: 500);
        }
    }

    public function showMarketPlace(ShipmentRequestFilter $filter)
    {
        try {
            $company = auth()->user()->shippingCompany;
            $shipmentRequests = $this->service->marketPlace($company, $filter);

            return ResponseHelper::success('messages.success', ShipmentRequestResource::collection($shipmentRequests)->resource);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.default_error', errors: $e->getMessage());
        }
    }

    public function showRequestDetails($id)
    {
        try {
            $shipmentRequest = $this->service->showRequestDetails($id);
            return ResponseHelper::success('messages.success', ShipmentRequestResource::make($shipmentRequest)->additional(['withDetails' => true]));
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.default_error', errors: $e->getMessage());
        }   
    }

}
