<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

class RejectionResource extends JsonResource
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
            'factory_id' => $this->factory_id,
            'notes' => $this->notes,
            'rejected_at' => Carbon::parse($this->rejected_at)->toIso8601String(),
            'created_at' => $this->when($this->created_at, function() {
                return Carbon::parse($this->created_at)->toIso8601String();
            }),
            'updated_at' => $this->when($this->updated_at, function() {
                return Carbon::parse($this->updated_at)->toIso8601String();
            }),
        ];
    }
}