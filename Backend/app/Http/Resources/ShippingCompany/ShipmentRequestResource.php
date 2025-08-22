<?php

namespace App\Http\Resources\ShippingCompany;

use App\Enums\ShipmentRequestEnum;
use App\Enums\ShippingType;
use Illuminate\Http\Request;
use App\Http\Resources\Admin\CityResource;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\Factory\FactoryAddressResource;
use App\Http\Resources\Factory\ShipmentRequestItemResource;

class ShipmentRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $data = [];

        if ($this->isDetailsRoute($request)) {
            $data = [
                'id' => $this->id,
                'shipping_type' => $this->shipping_type,
                'shipping_type_text' => ShippingType::getLabel($this->shipping_type),
                'is_express' => $this->is_express,
                'status' => $this->status,
                'status_text' => ShipmentRequestEnum::getLabel($this->status),
    
                'factory' => [
                    'id' => $this->factory?->id,
                    'name' => $this->factory?->factory_name,
                    'user_name' => $this->factory?->user?->first_name . ' ' . $this->factory?->user?->last_name,
                    'user_phone' => $this->factory?->user?->phone,
                ],
                'factory_address' => new FactoryAddressResource($this->factoryAddress),

                'receiver_name' => $this->receiver_name,
                'receiver_phone' => $this->receiver_phone,
                'receiver_national_id' => $this->receiver_national_id,
                'receiver_address' => $this->receiver_address,
                'receiver_city' => new CityResource($this->whenLoaded('receiverCity')),
                'receiver_latitude' => $this->receiver_latitude,
                'receiver_longitude' => $this->receiver_longitude,
    
                'offers_count' => $this->offers_count,
                'customs_declaration' => $this->customs_declaration,
                'items' => ShipmentRequestItemResource::collection($this->whenLoaded('items')),
                'accepted_offer_id' => $this->accepted_offer_id,
                'order_id' => $this->shipment?->id,
                'totalWeight' => round($this->items->sum('weight') ,2),
                'totalVolume' => round($this->items->sum('volume') ,2),
                'created_at' => $this->created_at?->format('Y-m-d H:m:s'),
                'shipping_company_id' => $this->shipping_company_id,
    
            ];
            if(!is_null($this->currentCompanyOffer)){
                $data['has_offer'] = !is_null($this->currentCompanyOffer);
                $data['offer'] = $this->whenLoaded('currentCompanyOffer', function () {
                    return [
                        'id' => $this->currentCompanyOffer->id,
                        'status' => $this->currentCompanyOffer->status,
                    ];
                });
            }
            return $data;
        }

        return [
            'id' => $this->id,
            'shipping_type' => $this->shipping_type, 
            'shipping_type_text' => ShippingType::getLabel($this->shipping_type),
            'is_express' => $this->is_express,
            'status' => $this->status,
            'status_text' => ShipmentRequestEnum::getLabel($this->status),
            'materials' => $this->items->pluck('category')->flatten()->pluck('name')->unique()->values(),
            'from' => (new CityResource($this->factoryAddress->city))->getLocalizedName(),
            'to' =>  (new CityResource($this->receiverCity))->getLocalizedName(),
            'factory' => [
                    'id' => $this->factory?->id,
                    'name' => $this->factory?->factory_name,
                    'user_name' => $this->factory?->user?->first_name . ' ' . $this->factory?->user?->last_name,
                    'user_phone' => $this->factory?->user?->phone,
                ],
            'factory_address' => (new FactoryAddressResource($this->factoryAddress)),
            
            'receiver_name' => $this->receiver_name,
            'receiver_phone' => $this->receiver_phone,
            'receiver_national_id' => $this->receiver_national_id,
            'receiver_address' => $this->receiver_address,
            'receiver_city' => new CityResource($this->whenLoaded('receiverCity')),
            'receiver_latitude' => $this->receiver_latitude,
            'receiver_longitude' => $this->receiver_longitude,

            'items' => ShipmentRequestItemResource::collection($this->whenLoaded('items')),
            'offers_count' => $this->offers_count,
            'totalWeight' => round($this->items->sum('weight') ,2),
            'totalVolume' => round($this->items->sum('volume') ,2),
            'created_at' => $this->created_at?->format('Y-m-d H:m:s'),
            'shipping_company_id' => $this->shipping_company_id,
        ];
        
    }
    private function isDetailsRoute(): bool
    {
        return data_get($this->additional, 'withDetails', false);
    }

}
