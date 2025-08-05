<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ComplaintMessageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'complaint_id' => $this->complaint_id,
            'round' => ComplaintRoundResource::make($this->whenLoaded('round')),
            'sender_id' => $this->sender_id,
            'sender_type' => $this->sender_type,
            'message' => $this->message,
            'image' => $this->image_url,
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'isComplainant' => $this->is_complainant,
            'name' => $this->sender->company_name ?? $this->sender->factory_name ,
            'logo_image' => $this->sender->company_image ?? $this->sender->factory_image,
        ];
    }
}
