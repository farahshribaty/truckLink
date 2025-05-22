<?php

namespace App\Http\Requests\ShippingCompany;

use Illuminate\Foundation\Http\FormRequest;

class ClarificationRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'shipping_company_id' => 'prohibited',
            'shipment_request_id' => 'required|exists:shipment_requests,id',
            'question' => 'required|string|max:1000',
            'image' => 'nullable|image|max:2048',
        ];
    }

    public function attributes(): array
    {
        return trans('validation.attributes');
    }
}
