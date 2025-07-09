<?php

namespace App\Http\Requests\Authentication\Factory;

use Illuminate\Foundation\Http\FormRequest;
use App\Traits\FailedValidation;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    use FailedValidation;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $user = auth()->user();

        return [
            'first_name' => ['sometimes', 'string', 'max:255'],
            'last_name' => ['sometimes', 'string', 'max:255'],
            'phone' => [
                'sometimes', 
                'string', 
                'regex:/^(09|\\+?963)[0-9]{8}$/',
                Rule::unique('factory_users', 'phone')->ignore($user->id)
            ],
            'email' => [
                'sometimes',
                'string',
                'email',
                'max:255',
                Rule::unique('factory_users', 'email')->ignore($user->id)
            ],
            'factory_name' => ['sometimes', 'string', 'max:255'],
            'factory_image' => 'nullable|image|max:2048',
            'address' => ['sometimes', 'string', 'max:255'],
            'lang' => ['sometimes', 'string', 'in:en,ar'],
        ];
    }

    public function messages(): array
    {
        return [
            'first_name.string' => __('messages.first_name_string'),
            'last_name.string' => __('messages.last_name_string'),
            'phone.regex' => __('messages.phone_regex'),
            'phone.unique' => __('messages.phone_unique'),
            'email.email' => __('messages.email_invalid'),
            'email.unique' => __('messages.email_unique'),
            'factory_name.string' => __('messages.factory_name_string'),
            'address.string' => __('messages.address_string'),
        ];
    }
}
