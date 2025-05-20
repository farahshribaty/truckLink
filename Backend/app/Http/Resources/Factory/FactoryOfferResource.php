<?php

namespace App\Http\Resources\Factory;

use App\Http\Resources\ShippingCompany\CompanyInfoResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FactoryOfferResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'shipping_company' => $this->when($this->relationLoaded('shippingCompany'), 
                new CompanyInfoResource($this->shippingCompany)
            ),
            'shipment_request_id' => $this->shipment_request_id,
            'estimated_cost' => $this->estimated_cost,
            'estimated_time' => $this->estimated_time,
            'status' => $this->status,
            'status_text' => $this->getStatusText(),
            'valid_until' => $this->valid_until,
            'notes' => $this->notes,
            'receiver_branch_ids' => $this->receiver_branch_ids,
            'delivery_branch_id' => $this->delivery_branch_id,
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at->format('Y-m-d H:i:s'),
            'is_expired' => $this->valid_until ? now()->gt($this->valid_until) : false,
        ];
    }

    /**
     * Get the text representation of the status.
     *
     * @return string
     */
    protected function getStatusText(): string
    {
        return match ($this->status) {
            0 => 'pending',
            1 => 'accepted',
            2 => 'rejected',
            default => 'unknown',
        };
    }
}