<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShipmentRatingResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array
     */
    public function toArray(Request $request): array
    {
        $factory = $this->shipmentRequest->factory ?? null;
        $latestRating = $this->ratings()->latest()->first();
        
        return [
            'shipment_id' => $this->id,
            'average_rating' => $this->averageRating(),
            'comment' => $latestRating ? $latestRating->comment : null,
            'factory_id' => $factory ? $factory->id : null,
            'factory_name' => $factory ? $factory->factory_name : null,
            'factory_logo' => $factory && $factory->factory_logo ? url('storage/' . $factory->factory_logo) : null,
        ];
    }
} 