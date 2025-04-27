<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

class AdminResource extends JsonResource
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
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->when(!is_null($this->phone), $this->phone),
            'is_super_admin' => (bool) $this->is_super_admin,
            'is_active' => (bool) $this->is_active,
            'last_login_at' => $this->when(!is_null($this->last_login_at), function () {
                return $this->last_login_at->toIso8601String();
            }),
   
        ];
    }
}