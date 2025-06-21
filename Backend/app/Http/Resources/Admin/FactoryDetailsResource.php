<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FactoryDetailsResource extends JsonResource
{   
    public function toArray(Request $request): array
    {
        return [
            'user' => new FactoryUserResource($this->whenLoaded('user')),
            'factory' => new FactoryResource($this),
            'addresses' => FactoryAddressResource::collection($this->whenLoaded('addresses')),
            'main_address' => FactoryAddressResource::make($this->whenLoaded('mainAddress')),
            'commercial_records' => FactoryFileResource::collection($this->whenLoaded('files')),
            'employees' => FactoryUserResource::collection($this->whenLoaded('employees')),
            'verification_status' => $this->verification_status ?? null,
        ];
    }
}
