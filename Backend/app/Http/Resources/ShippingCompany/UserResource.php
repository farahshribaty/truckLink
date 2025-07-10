<?php

namespace App\Http\Resources\ShippingCompany;

use App\Enums\AccountStatus;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'first_name' => $this->first_name,
            'last_name' =>  $this->last_name,
            'full_name'    => $this->first_name . ' ' . $this->last_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'user_name' => $this->user_name,
            'account_status' => $this->account_status,
            'account_status_text' => AccountStatus::getLabel((int)$this->account_status),
            'shipping_company' => CompanyInfoResource::make($this->whenLoaded('shippingCompany')),
        ];
    }

}
