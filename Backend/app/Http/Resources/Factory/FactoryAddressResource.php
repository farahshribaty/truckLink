<?php

namespace App\Http\Resources\Factory;

use App\Http\Resources\Admin\CityResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FactoryAddressResource extends JsonResource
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
            'factory_id' => $this->factory_id,
            'address' => $this->address,
            'city' => new CityResource($this->city),
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'is_main' => (bool) $this->is_main,
        ];
    }
}