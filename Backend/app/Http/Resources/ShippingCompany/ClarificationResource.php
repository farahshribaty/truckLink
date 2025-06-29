<?php

namespace App\Http\Resources\ShippingCompany;

use Illuminate\Http\Resources\Json\JsonResource;

class ClarificationResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'shipment_request_id' => $this->shipment_request_id,
            'shipping_company_id' => $this->shipping_company_id,
            'comment' => $this->comment,
            'image' => $this->image,
            'created_at' => $this->created_at->diffForHumans(),
            'sender' => [
                'id' => $this->shippingCompany?->id,
                'name' => $this->shippingCompany?->company_name,
                'image' => $this->shippingCompany?->company_image,
            ],  
        ];
    }
}
