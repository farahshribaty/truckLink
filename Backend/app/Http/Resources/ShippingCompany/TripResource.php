<?php

namespace App\Http\Resources\ShippingCompany;

use App\Enums\TripStatus;
use App\Enums\TripType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TripResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'truck' => new TruckResource($this->whenLoaded('truck')),
            'driver' => new DriverResource($this->whenLoaded('driver')),
            'shipping_company' => new CompanyInfoResource($this->whenLoaded('shippingCompany')),
            'start_city_id' => $this->start_city_id,
            'end_city_id' => $this->end_city_id,
            'start_time' => $this->start_time?->format('Y-m-d H:i:s'),
            'end_time' => $this->end_time?->format('Y-m-d H:i:s'),
            'total_distance' => $this->total_distance,
            'estimated_time' => $this->estimated_time,
            'type' => $this->type,
            'type_text' => TripType::getLabel((int)$this->type),
            'status' => $this->status,
            'status_text' => TripStatus::getLabel((int)$this->status),
            'shipments' => ShipmentResource::collection($this->whenLoaded('shipments')),
            'checkpoints' => CheckpointsResource::collection($this->checkpoints->load('city', 'trip.shipments.shipmentRequest.factoryAddress.city')),
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
