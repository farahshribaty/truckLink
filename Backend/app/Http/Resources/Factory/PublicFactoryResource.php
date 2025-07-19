<?php

namespace App\Http\Resources\Factory;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PublicFactoryResource extends JsonResource
{
    public function toArray($request): array
    {
        $mainAddress = $this->addresses->first();

        if ($this->isDetailsRoute($request)) {
            return [
                'id' => $this->id,
                'factory_name' => $this->factory_name,
                'factory_image' => $this->factory_image,
                'registration_date' => optional($this->registration_date)->format('Y-m-d'),
                'main_address' => $mainAddress ? [
                    'city' => [
                        'id' => $mainAddress->city->id ?? null,
                        'name' => $mainAddress->city->name_en ?? null,
                    ],
                    'address' => $mainAddress->address ?? null,
                ] : null,
                'admin_user' => $this->user && $this->user->is_admin ? [
                    'id' => $this->user->id,
                    'name' => $this->user->user_name,
                    'email' => $this->user->email,
                    'phone' => $this->user->phone,
                ] : null,
            ];
        }
        return [
            'id' => $this->id,
            'factory_name' => $this->factory_name,
            'city' => $mainAddress?->city?->name_en,
            'city_id' => $mainAddress?->city_id,
        ];
    }

    private function isDetailsRoute(): bool
    {
        return data_get($this->additional, 'withDetails', false);
    }

    public function toDashboardArray()
    {
        return [
            'id'           => $this->id,
            'factory_name' => $this->factory_name,
            'email'        => $this->user->email,
            'logo'         => $this->factory_image,
            'created_at'   => $this->created_at?->format('Y-m-d H:m:s'), 
            'phone'        => $this->user->phone,
        ];
    }
}
