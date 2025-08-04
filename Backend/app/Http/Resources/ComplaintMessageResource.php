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
            'message' => $this->message,
            'image' => $this->image_url,
            'created_at' => $this->created_at,
            'isComplainant' => $this->is_complainant,
            'name' => optional($this->sender)->name,
            'logo_image' => optional($this->sender)->logo ?? null,
        ];
    }
}
