<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FactoryResource extends JsonResource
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
            'factory_name' => $this->factory_name,
            'description' => $this->description,
            'registration_date' => $this->registration_date->toIso8601String(),
            'active_status' => (bool) $this->active_status,
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
            
            // Relationships
            'user' => $this->whenLoaded('user', function() {
                return new FactoryUserResource($this->user);
            }),
            'addresses' => $this->whenLoaded('addresses', function() {
                return FactoryAddressResource::collection($this->addresses);
            }),
            'employees' => $this->whenLoaded('employees', function() {
                return FactoryUserResource::collection($this->employees);
            }),
        ];
    }
}