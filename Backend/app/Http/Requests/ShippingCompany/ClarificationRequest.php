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
            'comment' => 'required|string|max:2000',
            'image' => 'nullable|image' 
        ];
    }
}
