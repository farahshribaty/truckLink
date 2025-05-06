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
        // Get language from header
        $lang = $request->header('Accept-Language', 'en');
        
        return [
            'id' => $this->id,
            'factory_id' => $this->factory_id,
            'city_id' => $this->city_id,
            'address' => $this->address,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'is_main' => (bool) $this->is_main,
            
            // Always include city object with localized name
            'city' => $this->whenLoaded('city', function() use ($lang) {
                return [
                    'id' => $this->city->id,
                    'name' => $lang == 'ar' ? $this->city->name_ar : $this->city->name_en,
                ];
            }, function() use ($lang) {
                // If city is not loaded, load it manually
                if ($this->city_id) {
                    $city = \App\Models\City::find($this->city_id);
                    if ($city) {
                        return [
                            'id' => $city->id,
                            'name' => $lang == 'ar' ? $city->name_ar : $city->name_en,
                        ];
                    }
                }
                return null;
            }),
        ];
    }
}