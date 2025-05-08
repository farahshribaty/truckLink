<?php

namespace App\Http\Requests\Authentication\Factory;

use Illuminate\Foundation\Http\FormRequest;
use App\Traits\FailedValidation;

class ResetPasswordRequest extends FormRequest
{
    use FailedValidation;

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\Rule|array|string>
     */
    public function rules()
    {
        return [
            'token' => 'required|string',
            'email' => 'required|email|exists:factory_users,email',
            'password' => 'required|string|min:8|confirmed',
        ];
    }

    /**
     * Get custom error messages.
     *
     * @return array
     */
    public function messages()
    {
        return [
            'email.exists' => __('messages.email_not_found'),
            'password.confirmed' => __('messages.password_confirmation_mismatch'),
        ];
    }
}
