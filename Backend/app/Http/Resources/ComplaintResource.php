<?php

namespace App\Http\Resources;

use App\Enums\ComplaintStatus;
use App\Http\Resources\Admin\CityResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ComplaintResource extends JsonResource
{
    public function toArray(Request $request): array
    {    
        return [
            'id' => $this->id,
            'type' => ComplaintTypeResource::make($this->whenLoaded('type')) ?? '',
            'description' => $this->description,
            'status' => $this->status->value,
            'status_text' => ComplaintStatus::getLabel($this->status->value),
            'shipment_id' => $this->shipment_id,
            'current_round_number' => $this->current_round_number,
            'current_round_start_date' => $this->current_round_start_date?->format('Y-m-d H:i:s'),
            'total_rounds' => $this->rounds->count(),
            'rest_time_to_finish_round' => $this->remainingTime(),
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'isImComplainant' => $this->isComplainant(auth()->user()),
            'complainant_id' => $this->complainant_id,
            'complainant_name' => $this->complainant_name,
            'complainant_type_text' => class_basename(str_replace('\\\\', '\\', $this->complainant_type)),
            'defendant_id' => $this->defendant_id,
            'defendant_name' => $this->defendant_name,
            'defendant_type_text' => class_basename($this->defendant_type),
            'from_city' => CityResource::make($this->fromCity()) ,
            'to_city' => CityResource::make($this->toCity()) ,
            'expected_delivery_order' => $this->expectedTime()?->format('Y-m-d H:i:s') ?? null,
            'rounds' => ComplaintRoundResource::collection($this->whenLoaded('rounds')),
        ];
    }
    public function isComplainant($user): bool
    {
        if (!$user) return false;
        
        if ($user instanceof \App\Models\ShippingCompanyUser) {
            return $this->complainant_type === \App\Models\ShippingCompany::class &&
                $this->complainant_id === $user->shippingCompany->id;
        }

        if ($user instanceof \App\Models\FactoryUser) {
            return $this->complainant_type === \App\Models\Factory::class &&
                $this->complainant_id === $user->factory->id;
        }

        return false;
    }

}
