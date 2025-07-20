<?php

namespace App\Http\Resources\ShippingCompany;

use App\Enums\ShippingType;
use App\Http\Resources\Admin\VerificationRequestsResource;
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
            'average_rating' => round($this->averageRating(), 1) ?? 0.0,
            'rating_count' => $this->shipmentRatings()->count(),
            'is_available' => $this->resource['is_available'],
            'shipping_type' => $this->resource['shipping_type'],
            'shipping_type_text' => ShippingType::getLabel((int)$this->resource['shipping_type']),
            'orders_number' => $this->orders_number ?? 0,
            'offers_number' => $this->offers_number ?? 0,
            'branches' => BranchResource::collection($this->whenLoaded('branches')),
            'files' => FileResource::collection($this->whenLoaded('files')),
            'materials' => MaterialResource::collection($this->whenLoaded('materials')),
            'user' => UserResource::make($this->whenLoaded('user')),
            'shipments' => ShipmentResource::collection($this->whenLoaded('shipments')),
            'offers' => ShippingOfferResource::collection($this->whenLoaded('offers'))->additional(['withDetails' => true]),
            'verificationRequest' => VerificationRequestsResource::make($this->whenLoaded('verificationRequest')),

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
