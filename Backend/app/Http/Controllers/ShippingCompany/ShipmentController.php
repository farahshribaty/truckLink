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
use App\Models\ShippingCompanyFile;
use App\Services\ShippingCompany\DocumentService;
use App\Services\Factory\ShipmentRequestService;

class ShipmentController extends Controller
{
    protected ShipmentService $service;
    protected InvoiceService $invoiceService;
    protected DocumentService $documentService;
    protected ShipmentRequestService $shipmentRequestService;

    public function __construct(ShipmentService $service, InvoiceService $invoiceService, DocumentService $documentService, ShipmentRequestService $shipmentRequestService)
    {
        $this->service = $service;
        $this->invoiceService = $invoiceService;
        $this->documentService = $documentService;
        $this->shipmentRequestService = $shipmentRequestService;
    }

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
            $shipments = Shipment::where('shipping_company_id', $companyId)
                ->whereHas('ratings') // Only shipments that have ratings
                ->with(['shipmentRequest.factory', 'ratings.user'])
                ->get();
                
            return ResponseHelper::success('messages.company_shipments_ratings_fetched', \App\Http\Resources\ShipmentRatingResource::collection($shipments));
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

    /**
     * عرض ملف (صورة أو مستند) مشفر لشركة الشحن
     * @param int $fileId
     * @return \Illuminate\Http\Response|\Illuminate\Http\JsonResponse
     */
    public function viewFileForCompany($fileId)
    {
        $file = ShippingCompanyFile::findOrFail($fileId);
        $user = auth('shipping')->user();
        if ($file->shipping_company_id !== $user->shippingCompany->id) {
            return ResponseHelper::error('messages.document_access_denied', null, ['error_type' => 'document_access_denied'], 403);
        }
        $result = $this->documentService->getDocumentForView($fileId);
        if (!$result['success']) {
            return ResponseHelper::error('messages.document_view_failed', null, ['error_type' => 'document_view_failed']);
        }
        return response()->file(
            $result['file_path'],
            [
                'Content-Type' => $result['content_type'],
                'Content-Disposition' => 'inline',
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                'Pragma' => 'no-cache',
                'Expires' => '0',
                'X-Content-Type-Options' => 'nosniff'
            ]
        );
    }

    /**
     * View customs declaration file
     */
    public function viewCustomsDeclaration(int $shipmentRequestId)
    {
        try {
            $result = $this->shipmentRequestService->getCustomsDeclarationFile($shipmentRequestId);

            if (!$result['success']) {
                return ResponseHelper::error(
                    $result['message'],
                    null,
                    ['error_type' => $result['error_type']],
                    404
                );
            }

            // Return file as inline display
            return response()->file(
                $result['file_path'],
                [
                    'Content-Type' => $result['content_type'],
                    'Content-Disposition' => 'inline',
                    'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                    'Pragma' => 'no-cache',
                    'Expires' => '0',
                    'X-Content-Type-Options' => 'nosniff'
                ]
            );

        } catch (Exception $e) {
            return ResponseHelper::error(
                'messages.customs_declaration_view_failed',
                null,
                ['error_type' => 'customs_declaration_view_failed', 'error' => $e->getMessage()],
                500
            );
        }
    }

    /**
     * Download customs declaration file
     */
    public function downloadCustomsDeclaration(int $shipmentRequestId)
    {
        try {
            $result = $this->shipmentRequestService->getCustomsDeclarationFile($shipmentRequestId);

            if (!$result['success']) {
                return ResponseHelper::error(
                    $result['message'],
                    null,
                    ['error_type' => $result['error_type']],
                    404
                );
            }

            // Return file as download
            return response()->download(
                $result['file_path'],
                $result['filename'],
                [
                    'Content-Type' => $result['content_type'],
                    'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                    'Pragma' => 'no-cache',
                    'Expires' => '0',
                    'X-Content-Type-Options' => 'nosniff'
                ]
            );

        } catch (Exception $e) {
            return ResponseHelper::error(
                'messages.customs_declaration_download_failed',
                null,
                ['error_type' => 'customs_declaration_download_failed', 'error' => $e->getMessage()],
                500
            );
        }
    }
}
