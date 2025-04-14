<?php

namespace App\Http\Requests\Authentication\Factory;

use Illuminate\Foundation\Http\FormRequest;
use App\Traits\FailedValidation;

class ForgotPasswordRequest extends FormRequest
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
            'email' => ['required', 'email', 'exists:factory_users,email'],
            'user_name' => ['required', 'string', 'exists:factory_users,user_name'],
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
                'email.required' => 'البريد الإلكتروني مطلوب',
                'email.email' => 'البريد الإلكتروني غير صالح',
                'email.exists' => 'البريد الإلكتروني غير مسجل',
                'user_name.required' => 'اسم المستخدم مطلوب',
                'user_name.exists' => 'اسم المستخدم غير مسجل',
            ];
        }
        
        return [
            'email.required' => 'Email is required',
            'email.email' => 'Email is invalid',
            'email.exists' => 'Email is not registered',
            'user_name.required' => 'Username is required',
            'user_name.exists' => 'Username is not registered',
        ];
    }
}