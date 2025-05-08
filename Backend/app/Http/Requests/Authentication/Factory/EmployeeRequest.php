<?php

namespace App\Http\Requests\Authentication\Factory;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Traits\FailedValidation;

class EmployeeRequest extends FormRequest
{
    use FailedValidation;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'user_name' => ['required', 'string', 'max:255', 'unique:factory_users,user_name'],
            'password' => ['required', 'string', 'min:8'],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'phone' => ['sometimes', 'string', 'regex:/^(09|\+?963)[0-9]{8}$/', 'unique:factory_users,phone'],
            'email' => ['sometimes', 'string', 'email', 'max:255', 'unique:factory_users,email'],
            'lang' => ['sometimes', 'string', Rule::in(['en', 'ar'])],
        ];
    }

    /**
     * Get the custom messages for validation errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'user_name.required' => __('messages.user_name_required'),
            'user_name.unique' => __('messages.user_name_unique'),
            'password.required' => __('messages.password_required'),
            'password.min' => __('messages.password_min'),
            'first_name.required' => __('messages.first_name_required'),
            'last_name.required' => __('messages.last_name_required'),
            'phone.regex' => __('messages.phone_invalid'),
            'phone.unique' => __('messages.phone_unique'),
            'email.email' => __('messages.email_invalid'),
            'email.unique' => __('messages.email_unique'),
        ];
    }
}
