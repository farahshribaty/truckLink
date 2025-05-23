<?php

namespace App\Http\Resources\Factory;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PublicFactoryResource extends JsonResource
{
    public function toArray($request): array
    {
        $mainAddress = $this->addresses->where('is_main', true)->first();

        return [
            'id' => $this->id,
            'factory_name' => $this->factory_name,
            'city' => $mainAddress?->city?->name_en,
            'city_id' => $mainAddress?->city?->id,
        ];
    }
}
