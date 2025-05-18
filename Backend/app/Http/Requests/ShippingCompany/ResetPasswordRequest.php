<?php

namespace App\Http\Requests\ShippingCompany;

use Illuminate\Foundation\Http\FormRequest;

class ResetPasswordRequest extends FormRequest
{

    public function rules(): array
    {
        return [
            'token' => 'required|string',
            'email' => 'required|email|exists:shipping_company_users,email',
            'password' => 'required|string|min:8|confirmed',
        ];
    }

    public function attributes(): array
    {
        return trans('validation.attributes');
    }
}
