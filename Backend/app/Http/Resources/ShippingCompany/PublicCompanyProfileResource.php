<?php

namespace App\Http\Resources\ShippingCompany;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PublicCompanyProfileResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'company_name' => $this->company_name,
            'company_image' => $this->company_image ? asset('storage/' . $this->company_image) : null,
            'cover_image' => $this->cover_image ? asset('storage/' . $this->cover_image) : null,
            'description' => $this->description,
            'founding_date' => $this->founding_date,
            'shipping_type' => $this->shipping_type,
            'working_days' => [
                'start_day' => $this->start_day,
                'end_day' => $this->end_day,
            ],
            'working_hours' => [
                'start_hour' => $this->start_hour,
                'end_hour' => $this->end_hour,
            ],
            'materials' => MaterialResource::collection($this->whenLoaded('materials'))
        ];
    }
}
