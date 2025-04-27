<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

class NotificationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'title' => $this->title,
            'body' => $this->body,
            'type' => $this->type,
            'read' => (bool) $this->read,
            'data' => json_decode($this->data, true),
            'created_at' => Carbon::parse($this->created_at)->toIso8601String(),
            'updated_at' => $this->when($this->updated_at, function() {
                return Carbon::parse($this->updated_at)->toIso8601String();
            }),
        ];
    }
}