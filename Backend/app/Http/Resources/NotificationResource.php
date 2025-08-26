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
            'title' => isset($data['title_key']) 
                ? __($data['title_key'], $data['title_data'] ?? []) 
                : ($data['title'] ?? ''),
            'body' => isset($data['body_key']) 
                ? __($data['body_key'], [
                    ...($data['body_data'] ?? []),
                    'status' => isset($data['body_data']['status'])
                        ? __($data['body_data']['status'])
                        : null,
                ])
                : ($data['body'] ?? ''),
            'type' => $data['type'] ?? 'message',
            'timestamp' => $this->created_at->format('Y-m-d H:m:s'),
            'link' => $data['link'] ?? null,
        ];
    }
}
