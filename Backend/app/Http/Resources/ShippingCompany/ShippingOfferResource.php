<?php

namespace App\Http\Resources\ShippingCompany;

use App\Enums\RequestStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShippingOfferResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'shipping_company' => CompanyInfoResource::make($this->whenLoaded('shippingCompany')),
            'shipment_request_id' => $this->shipment_request_id,
            'estimated_cost' => $this->estimated_cost,
            'estimated_time' => $this->estimated_time->diffForHumans(),
            'status' => $this->status,
            'status_text' => __('messages.status_' . (RequestStatus::getLabel($this->status))),
            'valid_until' => $this->valid_until,
            'notes' => $this->notes,
            'receiver_branch_ids' => $this->receiver_branch_ids,
            'delivery_branch_id' => $this->delivery_branch_id,
            'created_at' => $this->created_at->diffForHumans(),
        ];
    }
}
