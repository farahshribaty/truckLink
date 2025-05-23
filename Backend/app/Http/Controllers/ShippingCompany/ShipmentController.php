<?php

namespace App\Http\Controllers\ShippingCompany;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\ShippingCompany\StoreShipmentRequest;
use App\Http\Resources\ShippingCompany\ShipmentResource;
use App\Services\ShippingCompany\ShipmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShipmentController extends Controller
{
    public function __construct(protected ShipmentService $service){}

    public function index(Request $request): JsonResponse
    {
        try{

            $shipments = $this->service->getAllForShippingCompany(auth()->user()->shippingCompany->id , $request);
            return ResponseHelper::success('messages.shipments_fetched_successfully', ShipmentResource::collection($shipments)->resource);

        } catch (\Exception $e) {
            return ResponseHelper::error('messages.shipments_fetch_failed', errors: $e->getMessage());
        }
    }

    public function show(int $id): JsonResponse
    {
        try{
            $shipment = $this->service->getOneForShippingCompany($id, auth()->user()->shippingCompany->id);
            return ResponseHelper::success('messages.shipment_fetched_successfully',  ShipmentResource::make($shipment)->withDetails(true));

        } catch (\Exception $e) {
            return ResponseHelper::error('messages.shipment_fetch_failed', errors: $e->getMessage());
        }
    }

    public function store(StoreShipmentRequest $request): JsonResponse
    {
        try{
            $shipment = $this->service->create($request->validated(), auth()->user()->shipping_company->id);
            return ResponseHelper::success('messages.shipment_created_successfully', new ShipmentResource($shipment));
        
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.shipment_creation_failed', errors: $e->getMessage());
        }
    }

    public function shipmentsToFactory(Request $request, int $factoryId): JsonResponse
    {
        try{
            
            $companyId = auth()->user()->shippingCompany->id;
            $shipments = $this->service->getShipmentsToFactory($companyId, $factoryId, $request);

            return ResponseHelper::success('messages.shipments_fetched_successfully', ShipmentResource::collection($shipments)->resource);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.default_error', errors: $e->getMessage());
        }
    }

}
