<?php

namespace App\Http\Requests\Authentication\Factory;

use Illuminate\Foundation\Http\FormRequest;
use App\Traits\FailedValidation;

class RegisterRequest extends FormRequest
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
            'phone' => ['required', 'string', 'regex:/^(09|\\+?963)[0-9]{8}$/', 'unique:factory_users,phone'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:factory_users,email'],
            'factory_name' => ['required', 'string', 'max:255'],
            // 'contact_person' => ['required', 'string', 'max:255'],
            'commercial_record' => ['sometimes', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'lang' => ['sometimes', 'string', 'in:en,ar'],
        ];
    }
    public function userData(): array
    {
        return [
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'user_name' => $this->user_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'password' => $this->password,
            'is_admin' => true, 
        ];
    }
    
    public function factoryData(): array
    {
        return [
            'factory_name' => $this->factory_name,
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
                'phone.required' => 'رقم الهاتف مطلوب',
                'phone.regex' => 'رقم الهاتف غير صالح، يجب أن يكون رقم سوري',
                'phone.unique' => 'رقم الهاتف مستخدم بالفعل',
                'email.required' => 'البريد الإلكتروني مطلوب',
                'email.email' => 'البريد الإلكتروني غير صالح',
                'email.unique' => 'البريد الإلكتروني مستخدم بالفعل',
                'factory_name.required' => 'اسم المصنع مطلوب',
                // 'contact_person.required' => 'اسم الشخص المسؤول مطلوب',
           
                'commercial_record.mimes' => 'يجب أن يكون السجل التجاري بصيغة jpg أو jpeg أو png أو pdf',
                'commercial_record.max' => 'يجب ألا يتجاوز حجم السجل التجاري 5 ميجابايت',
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
            'phone.required' => 'Phone number is required',
            'phone.regex' => 'Phone number is invalid, must be a Syrian number',
            'phone.unique' => 'Phone number is already in use',
            'email.required' => 'Email is required',
            'email.email' => 'Email is invalid',
            'email.unique' => 'Email is already in use',
            'factory_name.required' => 'Factory name is required',
            // 'contact_person.required' => 'Contact person is required',
            'commercial_record.mimes' => 'Commercial record must be a jpg, jpeg, png, or pdf file',
            'commercial_record.max' => 'Commercial record must not exceed 5MB',
        ];
    }
}