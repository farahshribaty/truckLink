<?php

namespace App\Http\Requests\ShippingCompany;

use Illuminate\Foundation\Http\FormRequest;

class ChangeStatusRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'user_id' => 'required|exists:shipping_company_users,id',
            'type_id' => 'required|in:1,2,3',
            'duration' => 'required_if:type_id,2|nullable|integer|min:1',
        ];
    }
}
