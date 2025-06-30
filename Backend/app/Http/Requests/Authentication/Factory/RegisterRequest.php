<?php

namespace App\Http\Requests\Authentication\Factory;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Traits\FailedValidation;

class RegisterRequest extends FormRequest
{
    use FailedValidation;

    public function authorize(): bool
    {
        return true; 
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'lang' => $this->input('lang', 'en'),
        ]);
    }

    public function rules(): array
    {
        return [
            'user_name' => ['required', 'string', 'max:255', 'unique:factory_users,user_name'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^(09|\+?963)[0-9]{8}$/', 'unique:factory_users,phone'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:factory_users,email'],
            'factory_name' => ['required', 'string', 'max:255'],
            'factory_image' => 'nullable|image|max:2048',
            'commercial_record' => ['sometimes', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        $prefix = $this->lang === 'ar' ? 'messages_ar' : 'messages';

        return [
            'user_name.required' => __("$prefix.user_name_required"),
            'user_name.unique' => __("$prefix.user_name_unique"),
            'password.required' => __("$prefix.password_required"),
            'password.min' => __("$prefix.password_min"),
            'password.confirmed' => __("$prefix.password_confirmed"),
            'first_name.required' => __("$prefix.first_name_required"),
            'last_name.required' => __("$prefix.last_name_required"),
            'phone.required' => __("$prefix.phone_required"),
            'phone.regex' => __("$prefix.phone_invalid"),
            'phone.unique' => __("$prefix.phone_unique"),
            'email.required' => __("$prefix.email_required"),
            'email.email' => __("$prefix.email_invalid"),
            'email.unique' => __("$prefix.email_unique"),
            'factory_name.required' => __("$prefix.factory_name_required"),
            'commercial_record.mimes' => __("$prefix.commercial_record_mimes"),
            'commercial_record.max' => __("$prefix.commercial_record_max"),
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
            'factory_image' => $this->factory_image,
        ];
    }
}
