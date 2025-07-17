<?php

namespace App\Http\Resources\ShippingCompany;

use App\Enums\AccountStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DriverResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $account_status_text = $this->account_status === 0 ? AccountStatus::UNACTIVE->value : AccountStatus::ACTIVE->value;
        
        return [
            'id'                    => $this->id,
            'shipping_company_id'   => $this->shipping_company_id,
            'first_name'            => $this->first_name,
            'last_name'             => $this->last_name,
            'phone'                 => $this->phone,
            'age'                   => $this->age,
            'national_id'           => $this->national_id,
            'account_status'        => $this->account_status,
            'account_status_text'   => __('messages.account_status_' . strtoupper(AccountStatus::getLabel((int)$account_status_text))),
            'is_available'          => $this->is_available,
            'created_at'            => $this->created_at?->diffForHumans(),
            'updated_at'            => $this->updated_at?->diffForHumans(),
            'totalTrips'            => $this->trips()->count()
        ];
    }

}
