<?php

namespace App\Services;

use App\Enums\ClarificationStatus;
use App\Models\Clarification;
use App\Models\ShipmentRequest;
use Illuminate\Auth\Access\AuthorizationException;
use Symfony\Component\Console\Input\Input;

class ClarificationService
{
    public function create(array $data)
    {
        $clarification = Clarification::create($data);
        return $clarification->fresh();
    }

    public function answer(int $id, string $answer)
    {
        if(!auth()->guard('factory')->check())
        {
            throw new AuthorizationException(__('messages.unauthorized'));
        }
        $clarification = Clarification::findOrFail($id);

        $clarification->update([
            'answer' => $answer,
            'status' => ClarificationStatus::Answered->value,
            'answered_at' => now(),
        ]);

        return $clarification;
    }

    public function getAllForCompany($companyId , $requets)
    {
        return Clarification::where('shipping_company_id', $companyId)->paginate($requets->perPage ?? 5);
    }

    public function getById(int $id)
    {
        $clarification = Clarification::findOrFail($id);
        if (auth()->user()?->shippingCompany &&$clarification->shipping_company_id !== auth()->user()->shippingCompany->id) {
            throw new AuthorizationException(__('messages.unauthorized'));
        }
    
        return $clarification;
    }

    public function getByshipmentRequestId($shipmentRequest , $requets){
        $clarifications = Clarification::where('shipment_request_id' , $shipmentRequest->id)->paginate($requets->perPage ?? 5);
        return $clarifications;
    }
}