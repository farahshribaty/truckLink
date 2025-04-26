<?php

namespace App\Http\Resources\Factory;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FactoryUserResource extends JsonResource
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
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'full_name' => $this->first_name . ' ' . $this->last_name,
            'user_name' => $this->user_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'is_admin' => (bool) $this->is_admin,
            'is_verified' => (bool) $this->is_verified,
            'is_active' => (bool) $this->is_active,
            'is_blocked' => $this->is_blocked === 'true',
            'block_reason' => $this->when($this->is_blocked === 'true', $this->block_reason),
            'factory_id' => $this->when($this->factory_id, $this->factory_id),
        
            
            // Relationships
            'factory' => $this->whenLoaded('factory', function() {
                return [
                    'id' => $this->factory->id,
                    'factory_name' => $this->factory->factory_name,
                    'registration_date' => $this->factory->registration_date->toIso8601String(),
                    'active_status' => (bool) $this->factory->active_status,
                ];
            }),
        ];
    }
}