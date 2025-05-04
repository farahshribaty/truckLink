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
            'company_name' => $this->resource['company_name'],
            'logo' => $this->when(
                !empty($this->resource['company_image']),
                fn () => asset('storage/'.$this->resource['company_image']),
                null
            ),
            'description' => $this->resource['description'],
            'operating_days' => [
                'start' => $this->formatDay($this->resource['start_day']),
                'end' => $this->formatDay($this->resource['end_day']),
            ],
            'working_hours' => [
                'start' => $this->resource['start_hour'],
                'end' => $this->resource['end_hour'],
            ],
            'shipping_type' => ShippingType::getLabel($this->resource['shipping_type']),
            'branches' => BranchResource::collection($this->whenLoaded('branches')),
            'materials' => MaterialResource::collection($this->whenLoaded('materials')),
        ];
    }

    protected function formatDay(int $day): string
    {
        return match($day) {
            1 => 'Monday',
            2 => 'Tuesday',
            3 => 'Wednesday',
            4 => 'Thursday',
            5 => 'Friday',
            6 => 'Saturday',
            7 => 'Sunday',
            default => 'Invalid day',
        };
    }

}
