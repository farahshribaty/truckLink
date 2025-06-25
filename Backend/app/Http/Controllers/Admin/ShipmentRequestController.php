<?php

namespace App\Http\Controllers\Admin;

use App\Filters\FactoryMarketplaceFilter;
use App\Helpers\ResponseHelper;
use App\Http\Resources\Factory\ShipmentRequestResource;
use App\Services\Factory\ShipmentRequestService;
use Illuminate\Http\Request;

class ShipmentRequestController
{
    public function __construct(protected ShipmentRequestService $shipmentRequestService) {}
    
    public function getMarketPlace(Request $request)
    {
        try {
            $filter = new FactoryMarketplaceFilter($request);
            $shipmentRequests = $this->shipmentRequestService->getMarketplace($filter);
            
            return ResponseHelper::success('messages.marketplace_requests_fetched_successfully',ShipmentRequestResource::collection($shipmentRequests)->resource);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.marketplace_requests_fetch_failed' , errors: $e->getMessage());
        }
    }

    public function showRequestDetails(int $shipmentRequestId)
    {
        try {
            $shipmentRequest = $this->shipmentRequestService->showRequestDetails($shipmentRequestId);
            return ResponseHelper::success('messages.success', ShipmentRequestResource::make($shipmentRequest)->additional(['withDetails' => true]));
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.default_error', errors: $e->getMessage());
        }   
    }
}