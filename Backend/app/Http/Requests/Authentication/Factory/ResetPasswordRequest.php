<?php

namespace App\Http\Requests\Authentication\Factory;

use Illuminate\Foundation\Http\FormRequest;
use App\Traits\FailedValidation;

class ResetPasswordRequest extends FormRequest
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
            'verification_code' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:8', 'confirmed'],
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
                'verification_code.required' => 'رمز التحقق مطلوب',
                'new_password.required' => 'كلمة المرور الجديدة مطلوبة',
                'new_password.min' => 'يجب أن تتكون كلمة المرور الجديدة من 8 أحرف على الأقل',
                'new_password.confirmed' => 'تأكيد كلمة المرور الجديدة غير متطابق',
            ];
        }
        
        return [
            'email.required' => 'Email is required',
            'email.email' => 'Email is invalid',
            'email.exists' => 'Email is not registered',
            'verification_code.required' => 'Verification code is required',
            'new_password.required' => 'New password is required',
            'new_password.min' => 'New password must be at least 8 characters',
            'new_password.confirmed' => 'New password confirmation does not match',
        ];
    }
}