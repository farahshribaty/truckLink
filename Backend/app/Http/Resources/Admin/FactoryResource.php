<?php

namespace App\Http\Resources\Admin;

use App\Enums\AccountStatus;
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
            'factory_image' => $this->factory_image,
            'registration_date' => $this->registration_date->format('Y-m-d H:m:s'),
            'active_status' => (bool) $this->active_status,
            'orders_number' => $this->shipments_count,
            'requests_number' => $this->shipment_requests_count,
            'created_at' => $this->created_at->format('Y-m-d H:m:s'),
            'user' => $this->whenLoaded('user', function () {
                return [
                    'account_status' => $this->user->account_status,
                    'account_status_label' => AccountStatus::getLabel((int) $this->user->account_status),
                ];}),
            'files' => FactoryFileResource::collection($this->whenLoaded('files')),
            'address' =>  FactoryAddressResource::make($this->whenLoaded('mainAddress')),
            'employees' => FactoryUserResource::collection($this->whenLoaded('employees')),
            'shipments' => ShipmentResource::collection($this->whenLoaded('shipments')),
            'shipmentRequests' => ShipmentRequestResource::collection($this->whenLoaded('shipmentRequests')),
        ];
    }
}