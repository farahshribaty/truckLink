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
            'average_rating' => round($this->averageRating(), 1) ?? 0.0,
            'rating_count' => $this->shipmentRatings()->count(),
            'is_available' => $this->resource['is_available'],
            'shipping_type' => $this->resource['shipping_type'],
            'user' => UserResource::make($this->whenLoaded('user')),
            'branches' => BranchResource::collection($this->whenLoaded('branches')),
            'files' => FileResource::collection($this->whenLoaded('files')),
            'materials' => MaterialResource::collection($this->whenLoaded('materials'))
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

