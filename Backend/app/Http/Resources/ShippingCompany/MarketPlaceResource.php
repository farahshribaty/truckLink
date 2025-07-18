<?php

namespace App\Http\Resources\ShippingCompany;

use App\Enums\ShippingType;
use App\Http\Resources\Admin\CityResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MarketPlaceResource extends JsonResource
{

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'factoryName' => optional($this->factory)->factory_name,
            'factoryImage' => optional($this->factory)->factory_image, 
            'createdAt' => $this->created_at?->format('Y-m-d H:i:s'),
            'fromCity' => CityResource::make($this->factoryAddress->city),
            'toCity' => CityResource::make($this->receiverCity),
            'shippingType' => ShippingType::getLabel($this->shipping_type) ?? 'Unknown',
            'instantDelivery' => (bool) $this->is_express,
        ];
    }
}
