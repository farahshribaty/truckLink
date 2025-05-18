<?php

namespace App\Http\Requests\ShippingCompany;

use Illuminate\Foundation\Http\FormRequest;

class ForgetPasswordRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'email' => 'required|email|exists:shipping_company_users,email',
        ];
    }

    public function attributes(): array
    {
        return trans('validation.attributes');
    }
}
