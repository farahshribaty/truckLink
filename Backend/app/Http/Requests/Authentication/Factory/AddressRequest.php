<?php

namespace App\Http\Requests\Authentication\Factory;

use Illuminate\Foundation\Http\FormRequest;
use App\Traits\FailedValidation;

class AddressRequest extends FormRequest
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
            'city_id' => ['required', 'numeric', 'exists:cities,id'],
            'latitude' => ['required', 'numeric'],
            'longitude' => ['required', 'numeric'],
            'address' => ['required', 'string', 'max:255'],
            'is_main' => ['sometimes', 'boolean'],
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
            'city_id.required' => __('messages.city_required'),
            'city_id.numeric' => __('messages.city_must_be_numeric'),
            'city_id.exists' => __('messages.city_not_exists'),
            'latitude.required' => __('messages.latitude_required'),
            'latitude.numeric' => __('messages.latitude_must_be_numeric'),
            'longitude.required' => __('messages.longitude_required'),
            'longitude.numeric' => __('messages.longitude_must_be_numeric'),
            'address.required' => __('messages.address_required'),
            'address.string' => __('messages.address_must_be_string'),
            'address.max' => __('messages.address_too_long'),
            'is_main.boolean' => __('messages.is_main_must_be_boolean'),
        ];
    }
}