<?php

namespace App\Http\Resources\ShippingCompany;

use App\Enums\ShippingType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompanyInfoResource extends JsonResource
{
   
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource['id'],
            'company_name' => $this->resource['company_name'],
            'company_email' => $this->resource['company_email'],
            'company_image' => $this->company_image ? $this->company_image : null,
            'cover_image' => $this->cover_image ?  $this->cover_image : null,
            'description' => $this->resource['description'],
            'founding_date' => $this->resource['founding_date'],
            'operating_days' => [
                'start' => $this->formatDay($this->resource['start_day'] ?? 1),
                'end' => $this->formatDay($this->resource['end_day'] ?? 7),
            ],
            'working_hours' => [
                'start' => $this->resource['start_hour'],
                'end' => $this->resource['end_hour'],
            ],
            'is_available' => $this->resource['is_available'],
            'shipping_type' => $this->resource['shipping_type'],
            'shipping_type_text' => ShippingType::getLabel((int)$this->resource['shipping_type']),
            'branches' => BranchResource::collection($this->whenLoaded('branches')),
            'materials' => MaterialResource::collection($this->whenLoaded('materials')),
            'user' => UserResource::make($this->whenLoaded('user')),
        ];
    }

    protected function formatDay(int $day): string
    {
        return match($day) {
            1 => 'Sunday',
            2 => 'Monday',
            3 => 'Tuesday',
            4 => 'Wednesday',
            5 => 'Thursday',
            6 => 'Friday',
            7 => 'Saturday',
            default => 'Invalid day',
        };
    }

}
