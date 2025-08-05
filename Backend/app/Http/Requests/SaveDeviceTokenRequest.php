<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveDeviceTokenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'token' => ['required', 'string', 'max:255','unique:device_tokens,token'],
            'platform' => ['required', 'in:android,ios,web'],
            'device_id' => ['required', 'string'],
        ];
    }
}
