<?php

namespace App\Http\Controllers\Factory;

use Illuminate\Http\Request;
use App\Helpers\ResponseHelper;
use App\Filters\ShipmentsFilter;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;
use App\Services\ShippingCompany\ShipmentService;
use App\Http\Resources\ShippingCompany\ShipmentResource;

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


}
