<?php

namespace App\Http\Resources\Factory;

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
            'city_id' => $this->city_id,
            'address' => $this->address,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'is_main' => (bool) $this->is_main,
      
            
            // Relationships
            'city' => $this->whenLoaded('city', function() {
                return [
                    'id' => $this->city->id,
                    'name_ar' => $this->city->name_ar,
                    'name_en' => $this->city->name_en,
                ];
            }),
        ];
    }
}