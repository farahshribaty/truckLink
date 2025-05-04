<?php

namespace App\Http\Requests\Authentication\Factory;

use Illuminate\Foundation\Http\FormRequest;
use App\Traits\FailedValidation;

class ChangePasswordRequest extends FormRequest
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
            'old_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:8', 'confirmed', 'different:old_password'],
            'lang' => ['sometimes', 'string', 'in:en,ar'],
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'old_password.required' => __('messages.old_password_required'),
            'old_password.string' => __('messages.old_password_must_be_string'),
            'new_password.required' => __('messages.new_password_required'),
            'new_password.string' => __('messages.new_password_must_be_string'),
            'new_password.min' => __('messages.new_password_min_length'),
            'new_password.confirmed' => __('messages.new_password_confirmation_mismatch'),
            'new_password.different' => __('messages.new_password_must_be_different'),
            'lang.string' => __('messages.lang_must_be_string'),
            'lang.in' => __('messages.lang_invalid'),
        ];
    }
}