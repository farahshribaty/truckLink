<?php

namespace App\Http\Resources\Factory;

use Illuminate\Http\Request;
use App\Enums\RequestStatus;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\ShippingCompany\CompanyInfoResource;
use App\Http\Resources\ShippingCompany\InvoiceResource;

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
            'shipment_request_id' => $this->shipment_request_id,
            'shipping_company_id' => $this->shipping_company_id,
            'estimated_cost' => $this->estimated_cost,
            'estimated_time' => $this->estimated_time,
            'status' => $this->status,
            'status_text' => RequestStatus::getLabel($this->status),
            'valid_until' => $this->valid_until,
            'notes' => $this->notes,
            'receiver_branch_ids' => $this->receiver_branch_ids,
            'delivery_branch_id' => $this->delivery_branch_id,
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at->format('Y-m-d H:i:s'),
            'is_expired' => $this->valid_until ? now()->gt($this->valid_until) : false,
            'shipping_company' => CompanyInfoResource::make($this->whenLoaded('shippingCompany')),
            'invoice' => InvoiceResource::make($this->whenLoaded('invoice')),
        ];
    }
}