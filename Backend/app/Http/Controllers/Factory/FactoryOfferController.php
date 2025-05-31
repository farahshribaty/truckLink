<?php

namespace App\Http\Controllers\Factory;

use Exception;
use App\Filters\OfferFilter;
use Illuminate\Http\Request;
use App\Helpers\ResponseHelper;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;
use App\Services\Factory\FactoryOfferService;
use App\Http\Resources\Factory\FactoryOfferResource;
use App\Services\ShippingCompany\ShipmentService;

class FactoryOfferController extends Controller
{
    public function __construct(protected FactoryOfferService $service , protected ShipmentService $shipmentService){} 

    public function getReceivedOffers(Request $request): JsonResponse
    {
        try {
            $user = auth()->user();

            $filters = new OfferFilter($request);
            $offers = $this->service->getReceivedOffers($user->factory->id, $filters);

            return ResponseHelper::success('messages.offers_fetched', FactoryOfferResource::collection($offers)->resource,
            );
        } catch (Exception $e) {            
            return ResponseHelper::error('messages.offers_fetch_failed', errors: $e->getMessage());
        }
    }

    public function getOffersForRequest(Request $request, int $requestId): JsonResponse
    {
        try {
            $user = auth('factory')->user();
            
            $filters = new OfferFilter($request);
            $offers = $this->service->getOffersForRequest($requestId, $user->factory->id, $filters);

            return ResponseHelper::success('messages.offers_fetched', FactoryOfferResource::collection($offers)->resource);
        } catch (Exception $e) {
            return ResponseHelper::error('messages.offers_fetch_failed' ,errors: $e->getMessage());
        }
    }

    public function acceptOffer(int $offerId): JsonResponse
    {
        try {
            $user = auth()->user();        
            $offer = $this->service->acceptOffer($offerId, $user->factory->id);
            $shipment = $this->shipmentService->create(['shipment_request_id' => $offer->shipment_request_id,], $offer->shipping_company_id);
            
            return ResponseHelper::success('messages.offer_accepted_and_order_created',new FactoryOfferResource($offer));

        } catch (Exception $e) {
            return ResponseHelper::error('messages.offer_acceptance_failed' ,errors: $e->getMessage());
        }
    }
    
    public function rejectOffer(int $offerId): JsonResponse
    {
        try {
            $user = auth()->user();
            $offer = $this->service->rejectOffer($offerId, $user->factory->id);

            return ResponseHelper::success('messages.offer_rejected',new FactoryOfferResource($offer));

        } catch (Exception $e) {
            return ResponseHelper::error('messages.offer_rejection_failed', errors: $e->getMessage());
        }
    }
}