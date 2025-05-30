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
            'user' => UserResource::make($this->whenLoaded('user')),
            'company_name' => $this->company_name,
            'company_image' => $this->company_image ? $this->company_image : null,
            'cover_image' => $this->cover_image ?  $this->cover_image : null,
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
            'is_available' => $this->resource['is_available'],
            'shipping_type' => $this->resource['shipping_type'],
            'branches' => BranchResource::collection($this->whenLoaded('branches')),
            'materials' => MaterialResource::collection($this->whenLoaded('materials'))
        ];
    }
}
