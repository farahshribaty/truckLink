<?php

namespace App\Http\Requests\Authentication\Factory;

use Illuminate\Foundation\Http\FormRequest;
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
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'phone' => ['sometimes', 'string', 'regex:/^(09|\\+?963)[0-9]{8}$/', 'unique:factory_users,phone'],
            'email' => ['sometimes', 'string', 'email', 'max:255', 'unique:factory_users,email'],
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
                'user_name.required' => 'اسم المستخدم مطلوب',
                'user_name.unique' => 'اسم المستخدم مستخدم بالفعل',
                'password.required' => 'كلمة المرور مطلوبة',
                'password.min' => 'يجب أن تتكون كلمة المرور من 8 أحرف على الأقل',
                'password.confirmed' => 'تأكيد كلمة المرور غير متطابق',
                'first_name.required' => 'الاسم الأول مطلوب',
                'last_name.required' => 'الاسم الأخير مطلوب',
                'phone.regex' => 'رقم الهاتف غير صالح، يجب أن يكون رقم سوري',
                'phone.unique' => 'رقم الهاتف مستخدم بالفعل',
                'email.email' => 'البريد الإلكتروني غير صالح',
                'email.unique' => 'البريد الإلكتروني مستخدم بالفعل',
            ];
        }
        
        return [
            'user_name.required' => 'Username is required',
            'user_name.unique' => 'Username is already taken',
            'password.required' => 'Password is required',
            'password.min' => 'Password must be at least 8 characters',
            'password.confirmed' => 'Password confirmation does not match',
            'first_name.required' => 'First name is required',
            'last_name.required' => 'Last name is required',
            'phone.regex' => 'Phone number is invalid, must be a Syrian number',
            'phone.unique' => 'Phone number is already in use',
            'email.email' => 'Email is invalid',
            'email.unique' => 'Email is already in use',
        ];
    }
}