<?php

namespace App\Http\Resources\ShippingCompany;

use App\Enums\TruckStatus;
use App\Enums\TruckType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TruckResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'plate_number' => $this->plate_number,
            'capacity' => $this->capacity,
            'truck_type' => $this->truck_type,
            'truck_type_text' => TruckType::getLabel((int)$this->truck_type),
            'status' => $this->status,
            'status_text' => __('messages.truck_status_' . TruckStatus::from($this->status)->name),
            'is_available' => $this->is_available,
            'created_at' => $this->created_at->diffForHumans(),
            'updated_at' => $this->updated_at->diffForHumans(),
        ];
    }
}
