<?php

namespace App\Http\Requests\ShippingCompany;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;

class RegisterRequest extends FormRequest
{

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:shipping_company_users,email',
            'phone' => ['required', 'string', 'regex:/^(09|\+?963)[0-9]{8}$/', 'unique:shipping_company_users,phone'],
            'location' => 'required|string|max:45',
            'user_name' => 'required|string|max:255|unique:shipping_company_users,user_name',
            'password' => 'required|string|min:8|confirmed',
            'company_name' => 'required|string|max:45',
            'company_image' => 'nullable|image|max:2048',
            'description' => 'nullable|string|max:255',
            'start_day' => 'required|integer|between:1,7',
            'end_day' => 'required|integer|between:1,7|gte:start_day',
            'start_hour' => 'required|date_format:H:i',
            'end_hour' => 'required|date_format:H:i|after:start_hour',
            'contact_numbers' => 'required|min:1',
            'shipping_type' => 'required|in:0,1,2',      
        ];
    }
    public function userData(): array
    {
        return Arr::only($this->validated(), [
            'first_name',
            'last_name',
            'email',
            'phone',
            'location',
            'user_name',
            'password',
        ]);
    }
    
    public function companyData(): array
    {
        return Arr::only($this->validated() , [
            'company_name',
            'company_image',
            'description',
            'start_day',
            'end_day',
            'start_hour',
            'end_hour',
            'contact_numbers',
            'shipping_type',
        ]);
    }
}
