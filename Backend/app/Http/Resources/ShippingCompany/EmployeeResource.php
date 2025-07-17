<?php

namespace App\Http\Resources\ShippingCompany;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmployeeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'first_name' => $this->first_name,
            'last_name' =>$this->last_name,
            'username' =>$this->user_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'manager_id' => $this->manager_id,
            'created_at' => $this->created_at->diffForHumans(),
        ];
    }
}
