<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ComplaintRoundResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'round_number' => $this->round_number,
            'start_date'   => $this->start_date?->format('Y-m-d H:m:s'),
            'end_date'     => $this->end_date?->format('Y-m-d H:m:s'),
            'messages'     => ComplaintMessageResource::collection($this->whenLoaded('messages')),
        ];
    }
}
