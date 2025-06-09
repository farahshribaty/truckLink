<?php

namespace App\Http\Controllers\ShippingCompany;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Services\ClarificationService;
use App\Http\Requests\ShippingCompany\ClarificationRequest;
use App\Http\Resources\ShippingCompany\ClarificationResource;

class ClarificationController extends Controller
{
    public function __construct(protected ClarificationService $service) {}

    public function store(ClarificationRequest $request)
    {
        try {
            $clarification = $this->service->store($request->validated());
            return ResponseHelper::success('messages.clarification_created', new ClarificationResource($clarification));
            
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.clarification_creation_failed', errors: $e->getMessage());
        }
    }

    public function showByShipmentRequest($shipmentRequestId)
    {
        try {
            $clarifications = $this->service->getByShipmentRequest($shipmentRequestId);
            return ResponseHelper::success('messages.clarifications_fetched', $clarifications);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.clarifications_fetch_failed', errors: $e->getMessage());
        }
    }
}
