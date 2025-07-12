<?php

namespace App\Http\Resources\ShippingCompany;

use App\Enums\CheckPointStatus;
use App\Http\Resources\Admin\CityResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Models\Branch;
use Illuminate\Support\Arr;

class CheckpointsResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $trip = $this->whenLoaded('trip');
        $type = $trip?->type;

        $city = $this->whenLoaded('city');
        if ($type === 0) {
            $shipment = $trip->shipments->first();
            $request = $shipment?->shipmentRequest;

            if ($city?->id === $request?->factoryAddress?->city_id) {
                return [
                    'checkpoint_id' => $this->id,
                    'checkpoint_status' => $this->status,
                    'checkpoint_status_text' => CheckPointStatus::getLabel($this->status),
                    'lat' => $request->factoryAddress->latitude,
                    'long' => $request->factoryAddress->longitude,
                    'city' => new CityResource($this->whenLoaded('city')),
                    'location' => $request->factoryAddress->address,
                    'phone' => $request->factoryAddress->factory->user->phone,
                ];
            }

            if ($city?->id === $request?->receiver_city_id) {
                return [
                    'checkpoint_id' => $this->id,
                    'checkpoint_status' => $this->status,
                    'checkpoint_status_text' => CheckPointStatus::getLabel($this->status),
                    'lat' => $request->receiver_latitude,
                    'long' => $request->receiver_longitude,
                    'city' => new CityResource($this->whenLoaded('city')),
                    'location' => $request->receiver_address, 
                    'phone' => $request->receiver_phone,
                ];
            }
        }

        if ($type === 1 && $trip->shippingCompany) {

            $branch = Branch::where([['city_id', $city->id ?? null],['shipping_company_id', $trip->shipping_company_id],])->where('is_main', true)->first();
            if ($branch) {
                $branchData = BranchResource::make($branch)->toArray($request);
                
                $modifiedBranchData = array_merge(
                    Arr::except($branchData, ['city_id']),
                    [
                        'city' => $branchData['city_id'], 
                        'lat' => (float)$branchData['lat'],
                        'long' => (float)$branchData['long']
                    ]
                );
                return array_merge($modifiedBranchData, [
                    'completed_at' => $this->completed_at,
                    'checkpoint_id' => $this->id,
                    'checkpoint_status' => $this->status,
                    'checkpoint_status_text' => CheckPointStatus::getLabel($this->status),
                ]);
            }
        
            return [
                'lat' => null,
                'long' => null,
                'location' => null,
                'phone' => null,
                'city' => new CityResource($this->whenLoaded('city')),
                'completed_at' => $this->completed_at,
                'checkpoint_id' => $this->id,
                'checkpoint_status' => $this->status,
                'checkpoint_status_text' => CheckPointStatus::getLabel($this->status),
            ];
        }

        return [];
    }
}
