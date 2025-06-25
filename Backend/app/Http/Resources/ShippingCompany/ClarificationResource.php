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
            'shipping_company' => [
                'id' => $this->shippingCompany?->id,
                'company_name' => $this->shippingCompany?->company_name,
                'company_image' => $this->shippingCompany?->company_image,
            ],  
        ];
    }
}
