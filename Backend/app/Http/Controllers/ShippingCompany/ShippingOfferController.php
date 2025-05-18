<?php

namespace App\Http\Controllers\ShippingCompany;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\ShippingCompany\MarketPlaceFilterRequest;
use App\Models\ShippingOffer;
use App\Http\Requests\ShippingCompany\ShippingOfferRequest;
use App\Http\Resources\ShippingCompany\ShippingOfferResource;
use App\Models\Branch;
use App\Models\ShipmentRequest;
use App\Services\ShippingCompany\ShippingOfferService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;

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
            $companyId = auth()->user()->shippingCompany->id;
            $status = $request->query('status');
            $sort = $request->query('sort'); 

            $offers = $this->service->getOffersForCompany($companyId, $status, $sort);
            return ResponseHelper::success('messages.success', ShippingOfferResource::collection($offers));
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.default_error');
        }
    }

    public function show($id)
    {
        try {
            $shippingOffer = ShippingOffer::find($id);
            if (!$shippingOffer) {
                return ResponseHelper::error('messages.offer_not_found', errors: 'Shipping offer not found.');
            }
            return ResponseHelper::success('messages.success', new ShippingOfferResource($shippingOffer));
            
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.default_error', errors: $e->getMessage());
        }
    }


    public function store(ShippingOfferRequest $request)
    {
        try{
            $companyId = auth()->user()->shippingCompany->id;
            $offer = $this->service->create($request->validated() , $companyId);
            return ResponseHelper::success('messages.offer_created', new ShippingOfferResource($offer));
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.offer_creation_failed', errors: $e->getMessage());
        }
    
    }

    public function update(ShippingOfferRequest $request, ShippingOffer $shippingOffer)
    {
        try {
            if ($shippingOffer->status !== 0) {
                return ResponseHelper::error('messages.offer_locked', null, [], 403);
            }

            $companyId = auth()->user()->shippingCompany->id;
            $offer = $this->service->update($shippingOffer ,$companyId, $request->validated());
            
            return ResponseHelper::success('messages.offer_updated', new ShippingOfferResource($offer));
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.default_error' , errors: $e->getMessage());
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

    public function showMarketPlace(MarketPlaceFilterRequest $request){
        try{
            $company = auth()->user()->shippingCompany;
            $materialIds = $request->input('materials', []);

            $shipmentRequests = $this->service->marketPlace($company , $materialIds);

            return ResponseHelper::success('messages.success', $shipmentRequests);

        } catch (\Exception $e) {
            return ResponseHelper::error('messages.default_error', errors: $e->getMessage());
        }
    }

}
