<?php

namespace App\Http\Controllers\Admin;

use App\Filters\FactoryMarketplaceFilter;
use App\Helpers\ResponseHelper;
use App\Http\Resources\Factory\ShipmentRequestResource;
use App\Services\Factory\ShipmentRequestService;
use Illuminate\Http\Request;
use Exception;

class ShipmentRequestController
{
    public function __construct(protected ShipmentRequestService $shipmentRequestService) {}
    
    public function index(Request $request)
    {
        try {
            $filter = new FactoryMarketplaceFilter($request);
            $shipmentRequests = $this->shipmentRequestService->getAllRequest($filter);
            return ResponseHelper::success('messages.shipment_requests_fetched_successfully', ShipmentRequestResource::collection($shipmentRequests)->resource);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.shipment_requests_fetch_failed', errors: $e->getMessage());
        }
    }

    public function marketPlace(Request $request)
    {
        try {
            $filter = new FactoryMarketplaceFilter($request);
            $shipmentRequests = $this->shipmentRequestService->getMarketplace($filter);
            return ResponseHelper::success('messages.shipment_requests_fetched_successfully', ShipmentRequestResource::collection($shipmentRequests)->resource);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.shipment_requests_fetch_failed', errors: $e->getMessage());
        }
    }

    public function show($id)
    {
        try {
            $shipmentRequest = $this->shipmentRequestService->showRequestDetails($id);
            return ResponseHelper::success('messages.success', ShipmentRequestResource::make($shipmentRequest)->additional(['withDetails' => true]));
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.default_error', errors: $e->getMessage());
        }
    }

    /**
     * View customs declaration file
     */
    public function viewCustomsDeclaration(int $shipmentRequestId)
    {
        try {
            $result = $this->shipmentRequestService->getCustomsDeclarationFile(
                $shipmentRequestId,
                'user'
            );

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
            $result = $this->shipmentRequestService->getCustomsDeclarationFile(
                $shipmentRequestId,
                'user'
            );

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