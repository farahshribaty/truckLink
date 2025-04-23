<?php

namespace App\Http\Requests\Authentication\Factory;

use Illuminate\Foundation\Http\FormRequest;
use App\Traits\FailedValidation;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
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
        $user =  auth()->user();
        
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
            // 'contact_person' => ['sometimes', 'string', 'max:255'],
            'address' => ['sometimes', 'string', 'max:255'],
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
                'first_name.string' => 'الاسم الأول يجب أن يكون نصًا',
                'last_name.string' => 'الاسم الأخير يجب أن يكون نصًا',
                'phone.regex' => 'رقم الهاتف غير صالح، يجب أن يكون رقم سوري',
                'phone.unique' => 'رقم الهاتف مستخدم بالفعل',
                'email.email' => 'البريد الإلكتروني غير صالح',
                'email.unique' => 'البريد الإلكتروني مستخدم بالفعل',
                'factory_name.string' => 'اسم المصنع يجب أن يكون نصًا',
                // 'contact_person.string' => 'اسم الشخص المسؤول يجب أن يكون نصًا',
                'address.string' => 'العنوان يجب أن يكون نصًا',
            ];
        }
        
        return [
            'first_name.string' => 'First name must be a string',
            'last_name.string' => 'Last name must be a string',
            'phone.regex' => 'Phone number is invalid, must be a Syrian number',
            'phone.unique' => 'Phone number is already in use',
            'email.email' => 'Email is invalid',
            'email.unique' => 'Email is already in use',
            'factory_name.string' => 'Factory name must be a string',
            // 'contact_person.string' => 'Contact person must be a string',
            'address.string' => 'Address must be a string',
        ];
    }
}