<?php

namespace App\Http\Requests\ShippingCompany;

use Illuminate\Foundation\Http\FormRequest;

class ShippingOfferRequest extends FormRequest
{
    public function prepareForValidation()
    {
        if (is_string($this->receiver_branch_ids)) {
            $this->merge([
                'receiver_branch_ids' => json_decode($this->receiver_branch_ids, true),
            ]);
        }
    }
   
    public function rules(): array
    {
        return [
            'shipping_company_id' => ['prohibited'],
            'shipment_request_id' => ['required', 'exists:shipment_requests,id'],
            'estimated_cost' => ['required', 'numeric', 'min:0'],
            'estimated_time' => ['required', 'date_format:Y-m-d H:i:s', 'after_or_equal:now'],
            'valid_until' => ['nullable', 'date_format:Y-m-d H:i:s'],
            'notes' => ['nullable', 'string'],
            'receiver_branch_ids' => ['nullable', 'array', 'min:1'],
            'receiver_branch_ids.*' => ['exists:branches,id'],
            'delivery_branch_id' => ['nullable', 'exists:branches,id'],
        ];
    }

    public function attributes(): array
    {
        return trans('validation.attributes');
    }
}
