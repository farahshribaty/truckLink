<?php

namespace App\Http\Resources\Factory;

use App\Enums\RequestStatus;
use App\Enums\ShippingType;
use Illuminate\Http\Resources\Json\JsonResource;

class ShipmentRequestResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        // Basic data for marketplace or listing
        $data = [
            'id' => $this->id,
            'factory_id' => $this->factory_id,
            'factory_name' => $this->factory->factory_name ?? null,
            'shipping_type' => $this->shipping_type, // Integer value
            'shipping_type_text' => ShippingType::getLabel($this->shipping_type), // Text label
            'is_express' => $this->is_express,
            'status' => $this->status, // Integer value
            'status_text' => RequestStatus::getLabel($this->status), // Text label
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at->format('Y-m-d H:i:s'),
        ];

        // Check if the request is for detailed information
        // If so, include additional information
        if ($request->routeIs('shipment-requests.show') || 
            $request->routeIs('shipment-requests.edit') || 
            $request->route('id') === $this->id) {
            
            // Factory address information
            $factoryAddress = $this->factoryAddress;
            if ($factoryAddress) {
                $data['factory_address'] = [
                    'id' => $factoryAddress->id,
                    'city_id' => $factoryAddress->city_id,
                    'city_name' => $factoryAddress->city->name_ar ?? null,
                    'latitude' => $factoryAddress->latitude,
                    'longitude' => $factoryAddress->longitude,
                    'address' => $factoryAddress->address,
                    'is_main' => $factoryAddress->is_main,
                ];
            }
            
            // Customs document
            $data['customs_document'] = $this->customs_document ? url('storage/' . $this->customs_document) : null;
            
            // Recipient information
            $data['recipient'] = [
                'name' => $this->receiver_name,
                'phone' => $this->receiver_phone,
                'national_id' => $this->receiver_national_id,
                'city_id' => $this->receiver_city_id,
                'city_name' => $this->receiverCity->name_ar ?? null,
                'latitude' => $this->receiver_latitude,
                'longitude' => $this->receiver_longitude,
            ];
            
            // Shipment items
            $data['shipments'] = ShipmentRequestItemResource::collection($this->items);
        }

        return $data;
    }
}