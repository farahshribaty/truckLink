<?php

namespace App\Http\Requests\ShippingCompany;

use Illuminate\Foundation\Http\FormRequest;

class ShippingOfferRequest extends FormRequest
{
   
    public function rules(): array
    {
        return [
            'shipping_company_id' => ['required', 'exists:shipping_companies,id'],
            'shipment_request_id' => ['required', 'exists:shipment_requests,id'],
            'estimated_cost' => ['required', 'numeric', 'min:0'],
            'estimated_time' => ['required', 'numeric', 'min:0'],
            'valid_until' => ['nullable', 'date'],  
            'notes' => ['nullable', 'string'],
            'receiver_branch_ids' => ['nullable', 'array'],
            'receiver_branch_ids.*' => ['exists:branches,id'],
            'delivery_branch_id' => ['nullable', 'exists:branches,id'],
        ];
    }
}
