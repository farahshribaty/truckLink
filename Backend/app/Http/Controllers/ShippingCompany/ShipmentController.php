<?php

namespace App\Http\Controllers\ShippingCompany;

use Illuminate\Http\Request;
use App\Helpers\ResponseHelper;
use App\Filters\ShipmentsFilter;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;
use App\Filters\FactoryShipmentRequestFilter;
use App\Services\ShippingCompany\InvoiceService;
use App\Services\ShippingCompany\ShipmentService;
use App\Http\Requests\ShippingCompany\InvoiceRequest;
use App\Http\Resources\ShippingCompany\InvoiceResource;
use App\Http\Resources\ShippingCompany\ShipmentResource;
use App\Http\Requests\ShippingCompany\StoreShipmentRequest;
use App\Http\Resources\ShippingCompany\ShipmentRequestResource;
use App\Http\Requests\ShippingCompany\ChangeShipmentStatusRequest;
use App\Models\Shipment;
use Exception;

class ShipmentController extends Controller
{
    public function __construct(protected ShipmentService $service ,protected InvoiceService $invoiceService){}

    public function index(Request $request): JsonResponse
    {
        try{
            $filters = new ShipmentsFilter($request);
            $shipments = $this->service->getAllForShippingCompany(auth('shipping')->user()->shippingCompany->id , $filters);
            return ResponseHelper::success('messages.shipments_fetched', ShipmentResource::collection($shipments)->resource);

        } catch (\Exception $e) {
            return ResponseHelper::error('messages.shipments_fetch_failed', errors: $e->getMessage());
        }
    }

    public function show(int $id): JsonResponse
    {
        try{
            $shipment = $this->service->getOneForShippingCompany($id, auth('shipping')->user()->shippingCompany->id);
            return ResponseHelper::success('messages.shipment_fetched',  ShipmentResource::make($shipment)->withDetails(true));

        } catch (\Exception $e) {
            return ResponseHelper::error('messages.shipment_fetch_failed', errors: $e->getMessage());
        }
    }

    public function store(StoreShipmentRequest $request): JsonResponse
    {
        try{
            $shipment = $this->service->create($request->validated(), auth('shipping')->user()->shipping_company->id);
            return ResponseHelper::success('messages.shipment_created', new ShipmentResource($shipment));
        
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.shipment_creation_failed', errors: $e->getMessage());
        }
    }

    public function shipmentsToFactory(Request $request, int $factoryId): JsonResponse
    {
        try{
            $companyId = auth('shipping')->user()->shippingCompany->id;
            $shipments = $this->service->getShipmentsToFactory($companyId, $factoryId, $request);

            return ResponseHelper::success('messages.shipments_fetched', ShipmentResource::collection($shipments)->resource);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.default_error', errors: $e->getMessage());
        }
    }

    public function assignedRequests(Request $request): JsonResponse
    {
        try {
            $companyId = auth('shipping')->user()->shippingCompany->id;
            $filter = new FactoryShipmentRequestFilter($request);
            $requests = $this->service->getAssignedRequests($companyId, $filter);
            return ResponseHelper::success('messages.shipment_requests_fetched_successfully', ShipmentRequestResource::collection($requests)->resource);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.shipment_requests_fetch_failed', errors: $e->getMessage());
        }
    }

    public function averageRating($id)
    {
        try {
            $companyId = auth('shipping')->user()->shippingCompany->id;
            $shipment = \App\Models\Shipment::where('id', $id)
                ->where('shipping_company_id', $companyId)
                ->first();
            if (!$shipment) {
                return ResponseHelper::error('messages.shipment_not_found', errors: 'Shipment not found or not owned by your company');
            }
            $average = $shipment->averageRating();
            return ResponseHelper::success('messages.shipment_average_rating_fetched', ['average_rating' => $average]);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.shipment_average_rating_fetch_failed', errors: $e->getMessage());
        }
    }

    public function allShipmentsRatings()
    {
        try {
            $companyId = auth('shipping')->user()->shippingCompany->id;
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

    public function changeInvoiceStatus(InvoiceRequest $request ,$invoiceId)
    {
        try {
            $companyId = auth('shipping')->user()->shippingCompany->id;
            $invoice = $this->invoiceService->changeInvoiceStatusByCompany($companyId , $invoiceId , $request->status);
            return ResponseHelper::success('messages.invoice_status_changed' , InvoiceResource::make($invoice)->additional(['withDetails' => true]));
        } catch (Exception $e) {
            return ResponseHelper::error('messages.invoice_change_status_failed' , errors: $e->getMessage());
        }
    }

    public function changeStatus(ChangeShipmentStatusRequest $request)
    {
        try {
            $companyId = auth('shipping')->user()->shippingCompany->id;
            $shipment = $this->service->changeShipmentStatus($companyId ,$request->shipment_id,  $request->status);
            return ResponseHelper::success('messages.shipment_status_changed' , ShipmentResource::make($shipment));
        } catch (Exception $e) {
            return ResponseHelper::error('messages.shipment_change_status_failed' , errors: $e->getMessage());
        }
    }
}
