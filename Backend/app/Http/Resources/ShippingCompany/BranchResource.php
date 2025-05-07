<?php

namespace App\Http\Resources\ShippingCompany;

use App\Http\Resources\Admin\CityResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BranchResource extends JsonResource
{

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'shipping_company_id' => $this->shipping_company_id,
            'city_id' => new CityResource($this->whenLoaded('city')),
            'location' => $this->location,
            'lat'  => $this->lat,
            'long'  => $this->long,
            'phone' => $this->phone,
            'is_main' => $this->is_main,
        ];
    }
}
