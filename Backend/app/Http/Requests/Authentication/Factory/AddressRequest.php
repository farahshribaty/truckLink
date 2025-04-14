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
        $lang = $this->input('lang', 'en');
        
        if ($lang === 'ar') {
            return [
                'city_id.required' => 'المدينة مطلوبة',
                'city_id.exists' => 'المدينة المحددة غير موجودة',
                'latitude.required' => 'خط العرض مطلوب',
                'latitude.numeric' => 'خط العرض يجب أن يكون رقمًا',
                'longitude.required' => 'خط الطول مطلوب',
                'longitude.numeric' => 'خط الطول يجب أن يكون رقمًا',
                'address.required' => 'العنوان مطلوب',
                'address.string' => 'العنوان يجب أن يكون نصًا',
                'is_main.boolean' => 'قيمة العنوان الرئيسي يجب أن تكون صحيحة أو خاطئة',
            ];
        }
        
        return [
            'city_id.required' => 'City is required',
            'city_id.exists' => 'Selected city does not exist',
            'latitude.required' => 'Latitude is required',
            'latitude.numeric' => 'Latitude must be a number',
            'longitude.required' => 'Longitude is required',
            'longitude.numeric' => 'Longitude must be a number',
            'address.required' => 'Address is required',
            'address.string' => 'Address must be a string',
            'is_main.boolean' => 'Is main must be a boolean value',
        ];
    }
}