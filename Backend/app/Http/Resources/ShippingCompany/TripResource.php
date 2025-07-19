<?php

namespace App\Http\Resources\ShippingCompany;

use App\Enums\TripStatus;
use App\Enums\TripType;
use App\Http\Resources\Admin\CityResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TripResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isDriver = request()->routeIs('driver.*');
        $isFactoryOrReceiver = request()->routeIs('factory.*') || request()->routeIs('receiver.*');
        $isAdminOrShipping = request()->routeIs('admin.*') || request()->routeIs('shipping_company.*');

        return [
            'id' => $this->id,
            'truck' => new TruckResource($this->whenLoaded('truck')),
            'driver' => new DriverResource($this->whenLoaded('driver')),
            'shipping_company' => [
                'id' => $this->shippingCompany->id,
                'company_name' => $this->shippingCompany->company_name,
                'company_image' => $this->shippingCompany->company_image,
            ],
            'start_city' => CityResource::make($this->whenLoaded('startCity')),
            'end_city' => CityResource::make($this->whenLoaded('endCity')),
            'start_time' => $this->start_time?->format('Y-m-d H:i:s'),
            'end_time' => $this->end_time?->format('Y-m-d H:i:s'),
            'total_distance' => $this->total_distance,
            'estimated_time' => $this->estimated_time,
            'type' => (int)$this->type,
            'type_text' => TripType::getLabel((int)$this->type),
            'status' => $this->status,
            'status_text' => TripStatus::getLabel((int)$this->status->value),
            'public_code' => $isFactoryOrReceiver || $isAdminOrShipping ? $this->public_code : null,
            'private_code' => $isDriver || $isAdminOrShipping ? $this->private_code : null,            
            'shipments' => ShipmentResource::collection($this->whenLoaded('shipments')),
            'lat' => $this->lat,
            'long' => $this->long,
            'checkpoints' => CheckpointsResource::collection($this->checkpoints->load('city', 'trip.shipments.shipmentRequest.factoryAddress.city')),
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
            'totalVolume' => $this->shipments->sum('total_volume'),
            'totalWeight' => $this->shipments->sum('total_weight'),
            'totalOrders' => $this->shipments->count(),
            'totalPrice' => round($this->shipments->pluck('invoice')->sum('amount') ,2),
            'commission' => round($this->shipments->pluck('invoice')->sum('commission_value') , 2),
            'finalPrice' => round($this->shipments->pluck('invoice')->sum('amount_after_commission') ,2),
        ];
    }
    public function toDashboardArray(): array
    {
        return [
            'id' => $this->id, 
            'status' => TripStatus::getLabel($this->status->value),
            'createdAt' => $this->created_at?->format('Y-m-d H:i:s'),
            'estimatedDelivery' => $this->end_time?->format('Y-m-d H:i:s'),
            'totalDistance' => $this->total_distance,
            'startTime' => $this->start_time?->format('Y-m-d H:i:s'),
            'endTime' => $this->end_time?->format('Y-m-d H:i:s'),
            'tripType' => TripType::getLabel((int)$this->type),
            'fromCity' => CityResource::make($this->startCity),
            'toCity' => CityResource::make($this->endCity),
            'totalWeight' => round($this->shipments->sum('total_weight'), 2),
            'totalVolume' => round($this->shipments->sum('total_volume'), 2),
            'totalOrders' => $this->shipments->count(),
        ];
    }
}
