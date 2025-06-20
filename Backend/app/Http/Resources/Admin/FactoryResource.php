<?php

namespace App\Http\Resources\Admin;

use App\Http\Resources\ShippingCompany\ShipmentRequestResource;
use App\Http\Resources\ShippingCompany\ShipmentResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FactoryResource extends JsonResource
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
            'factory_name' => $this->factory_name,
            'registration_date' => $this->registration_date->format('Y-m-d H:m:s'),
            'active_status' => (bool) $this->active_status,
            'orders_number' => $this->shipments_count,
            'requests_number' => $this->shipment_requests_count,
            'user' => new FactoryUserResource($this->whenLoaded('user')),
            'addresses' =>  FactoryAddressResource::collection($this->whenLoaded('addresses')),
            'employees' => FactoryUserResource::collection($this->whenLoaded('employees')),
            'shipments' => ShipmentResource::collection($this->whenLoaded('shipments')),
            'shipmentRequests' => ShipmentRequestResource::collection($this->whenLoaded('shipmentRequests')),

        ];
    }
}