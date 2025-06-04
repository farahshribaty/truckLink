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
        return [
            'id'                    => $this->id,
            'shipping_company_id'   => $this->shipping_company_id,
            'first_name'            => $this->first_name,
            'last_name'             => $this->last_name,
            'phone'                 => $this->phone,
            'age'                   => $this->age,
            'account_status'        => $this->account_status,
            'account_status_text'   => __('messages.account_status_' . strtoupper(AccountStatus::getLabel((int)$this->account_status))),
            'is_available'          => $this->is_available,
            'created_at'            => $this->created_at?->diffForHumans(),
            'updated_at'            => $this->updated_at?->diffForHumans(),
        ];
    }
}
