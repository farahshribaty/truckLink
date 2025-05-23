<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResponseHelper;
use App\Services\ClarificationService;
use App\Http\Resources\ClarificationResource;
use App\Http\Requests\ShippingCompany\ClarificationRequest;
use App\Models\ShipmentRequest;

class ClarificationController extends Controller
{
    public function __construct(protected ClarificationService $service) {}

    public function store(ClarificationRequest $request)
    {
        try {
            $data = $request->validated();
            $data['shipping_company_id'] = auth()->user()->shippingCompany->id;

            $clarification = $this->service->create($data);
            // dd($clarification);
            return ResponseHelper::success('messages.clarification_created', new ClarificationResource($clarification));
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.default_error', errors: $e->getMessage());
        }
    }

    public function answer(Request $request, $clarificationId)
    {
        $request->validate([
            'answer' => 'required|string|max:1000',
        ]);

        try {
            $clarification = $this->service->answer($clarificationId, $request->answer);
            return ResponseHelper::success('messages.clarification_answered', new ClarificationResource($clarification));
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.default_error', errors: $e->getMessage());
        }
    }

    public function index(Request $request)
    {
        try {
            $companyId = auth()->user()->shippingCompany->id;
            $clarifications = $this->service->getAllForCompany($companyId ,$request);

            return ResponseHelper::success('messages.success', ClarificationResource::collection($clarifications)->resource);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.default_error', errors: $e->getMessage());
        }
    }

    public function show($id)
    {
        try {
            $clarification = $this->service->getById($id);
            
            return ResponseHelper::success('messages.success', new ClarificationResource($clarification));
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.default_error', errors: $e->getMessage());
        }
    }

    public function getByShipmentRequestId(ShipmentRequest $id , Request $request){
        try {
            $clarifications = $this->service->getByshipmentRequestId($id , $request);

            return ResponseHelper::success('messages.success', ClarificationResource::collection($clarifications)->resource);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.default_error', errors: $e->getMessage());
        }
    }
}
