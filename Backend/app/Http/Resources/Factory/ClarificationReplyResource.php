<?php

namespace App\Http\Resources\Factory;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClarificationReplyResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'factory_id' => $this->factory_id,
            'shipment_request_id' => $this->shipment_request_id,
            'reply' => $this->reply,
            'image' => $this->image,
            'replied_at' => $this->replied_at?->diffForHumans(),
            'factory' => [
                'id' => $this->factory->id,
                'factory_name' => $this->factory->factory_name,
                'factory_image' => $this->factory->factory_image,
            ],
        ];
    }
}
