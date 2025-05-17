<?php

namespace App\Http\Requests\ShippingCompany;

use Illuminate\Foundation\Http\FormRequest;

class ShippingOfferRequest extends FormRequest
{
   
    public function rules(): array
    {
        return [
            'shipping_company_id' => ['prohibited'],
            'shipment_request_id' => ['required', 'exists:shipment_requests,id'],
            'estimated_cost' => ['required', 'numeric', 'min:0'],
            'estimated_time' => ['required', 'date_format:Y-m-d H:i:s'],
            'valid_until' => ['required', 'date_format:Y-m-d H:i:s'],
            'notes' => ['nullable', 'string'],
            'receiver_branch_ids' => ['required', 'array'],
            'receiver_branch_ids.*' => ['exists:branches,id'],
            'delivery_branch_id' => ['required', 'exists:branches,id'],
        ];
    }
}
