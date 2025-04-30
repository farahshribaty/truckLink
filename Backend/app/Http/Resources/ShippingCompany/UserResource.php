<?php

namespace App\Http\Resources\ShippingCompany;

use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'name' => $this->first_name . ' ' . $this->last_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'user_name' => $this->user_name,
            'company' => CompanyInfoResource::make($this->whenLoaded('shippingCompany')),
        ];
    }

}
