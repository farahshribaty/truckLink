<?php

namespace App\Http\Resources\Admin;

use App\Enums\AccountStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FactoryUserResource extends JsonResource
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
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'full_name' => $this->full_name,
            'user_name' => $this->user_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'is_admin' => (bool) $this->is_admin,
            'is_factory' => (bool) $this->is_factory,
            'account_status' => $this->account_status,
            'account_status_label' => $this->account_status_label,
            'block_reason' => $this->when($this->account_status === AccountStatus::BLOCKED->value , $this->block_reason),
            'factory' => new FactoryResource($this->whenLoaded('factory')),
            'files' => FactoryFileResource::collection($this->whenLoaded('files')),
        ];
    }
}