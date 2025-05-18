<?php

namespace App\Http\Requests\ShippingCompany;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{

    public function rules(): array
    {
        return [
            'user_name' => 'required|string',
            'password' => 'required|string',
        ];
    }

    public function attributes(): array
    {
        return trans('validation.attributes');
    }
}
