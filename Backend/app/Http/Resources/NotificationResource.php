<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NotificationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $data = is_string($this->data) ? json_decode($this->data, true) : $this->data;

        return [
            'id' => $this->id,
            'title' => $data['title'] ?? '',
            'body' => $data['body'] ?? '',
            'type' => $data['type'] ?? 'message',
            'timestamp' => $this->created_at,
            'link' => $data['link'] ?? null,
        ];
    }
}
