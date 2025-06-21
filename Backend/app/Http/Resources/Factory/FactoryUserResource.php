<?php

namespace App\Http\Resources\Factory;

use App\Enums\AccountStatus;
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
        // For backwards compatibility, derive old boolean flags from account_status
        $is_verified = $this->isVerified();
        $is_active = $this->isActive();
        $is_blocked = $this->isBlocked();
        $is_pending = $this->isPendingVerification();
        
        return [
            'id' => $this->id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'full_name' => $this->full_name,
            'user_name' => $this->user_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'is_admin' => (bool) $this->is_admin,
            'is_factory' => (bool) $this->is_factory,
            
            // Account status information
            'account_status' => $this->account_status,
            'account_status_label' => $this->account_status_label,
            
            // For backwards compatibility
            'is_verified' => $is_verified,
            'is_active' => $is_active, 
            'is_blocked' => $is_blocked,
            'is_pending' => $is_pending,
            
            // Only include block_reason when user is blocked
            'block_reason' => $this->when($is_blocked, $this->block_reason),
            
            'factory_id' => $this->when($this->factory_id, $this->factory_id),
            
            // Relationships
            'factory' => $this->whenLoaded('factory', function() {
                return [
                    'id' => $this->factory->id,
                    'factory_name' => $this->factory->factory_name,
                    'factory_image' => $this->factory->factory_image,
                    'registration_date' => $this->factory->registration_date,
                    'active_status' => (bool) $this->factory->active_status,
                ];
            }),
        ];
    }
}