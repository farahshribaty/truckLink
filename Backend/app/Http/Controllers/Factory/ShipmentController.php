<?php

namespace App\Http\Controllers\Factory;

use Illuminate\Http\Request;
use App\Helpers\ResponseHelper;
use App\Filters\ShipmentsFilter;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;
use App\Services\ShippingCompany\ShipmentService;
use App\Http\Resources\ShippingCompany\ShipmentResource;
use App\Http\Requests\Factory\RateShipmentRequest;
use App\Services\Factory\ShipmentRequestService;
use Illuminate\Support\Facades\Auth;
use App\Models\Shipment;

class ShipmentController extends Controller
{
    public function __construct(protected ShipmentService $service){}

    public function index(Request $request): JsonResponse
    {
        try{
            $filters = new ShipmentsFilter($request);
            $shipments = $this->service->getAllForFactory(auth()->user()->factory->id , $filters);
            return ResponseHelper::success('messages.shipments_fetched', ShipmentResource::collection($shipments)->resource);

        } catch (\Exception $e) {
            return ResponseHelper::error('messages.shipments_fetch_failed', errors: $e->getMessage());
        }
    }

    public function show(int $id): JsonResponse
    {
        try{
            $shipment = $this->service->getOneForFactory($id, auth()->user()->factory->id);
            return ResponseHelper::success('messages.shipment_fetched',  ShipmentResource::make($shipment)->withDetails(true));

        } catch (\Exception $e) {
            return ResponseHelper::error('messages.shipment_fetch_failed', errors: $e->getMessage());
        }
    }

    public function shipmentsFromCompany(Request $request, int $companyId): JsonResponse
    {
        try{
            $factoryId = auth()->user()->factory->id;
            $shipments = $this->service->getShipmentsFromCompany($factoryId, $companyId, $request);

            return ResponseHelper::success('messages.shipments', ShipmentResource::collection($shipments)->resource);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.shipments_fetch_failed', errors: $e->getMessage());
        }
    }

    public function rateShipment(RateShipmentRequest $request, $shipmentId, ShipmentService $shipmentService)
    {
        try {
            $user = Auth::user();
            $shipment = \App\Models\Shipment::findOrFail($shipmentId);
            $shipmentService->rateShipment($shipment, $user, $request->validated());
            return ResponseHelper::success('messages.shipment_rated_successfully');
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.shipment_rating_failed', errors: $e->getMessage());
        }
    }
    public function companyShipmentsRatings($companyId)
    {
        try {
            $shipments = Shipment::where('shipping_company_id', $companyId)->get();
            $ratings = $shipments->map(function($shipment) {
                return [
                    'shipment_id' => $shipment->id,
                    'average_rating' => $shipment->averageRating(),
                ];
            });
            return ResponseHelper::success('messages.company_shipments_ratings_fetched', $ratings);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.company_shipments_ratings_fetch_failed', errors: $e->getMessage());
        }
    }

}
