<?php

namespace App\Http\Resources\ShippingCompany;

use App\Models\ShippingOffer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShipmentResource extends JsonResource
{
    protected bool $withDetails = false;

    public function withDetails(bool $value = true): static
    {
        $this->withDetails = $value;
        return $this;
    }

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'shipment_request_id' => $this->shipment_request_id,
            'shipping_company_id' => $this->shipping_company_id,
            'tracking_code' => $this->tracking_code,
            'total_weight' => $this->total_weight ?? 0,
            'total_volume' => $this->total_volume ?? 0,
            'payment_status' => $this->payment_status,
            'shipment_status' => $this->shipment_status,
            'delivered_at' => $this->delivered_at,  
            'created_at' => $this->created_at->diffForHumans(),
            'shipment_request' => ShipmentRequestResource::make($this->whenLoaded('shipmentRequest'))->additional(['withDetails' => $this->withDetails]),
            'offer' => ShippingOfferResource::make($this->whenLoaded('acceptedOffer')),
            'invoice' => InvoiceResource::make($this->whenLoaded('invoice')),

        ];
    }
}
