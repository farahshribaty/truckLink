<?php

namespace App\Http\Requests\ShippingCompany;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;

class RegisterRequest extends FormRequest
{

    public function prepareForValidation()
    {
        if (is_string($this->materials)) {
            $this->merge([
                'materials' => json_decode($this->materials, true),
            ]);
        }
    }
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
            'user_name' => 'required|string|max:255|unique:shipping_company_users,user_name',
            'password' => 'required|string|min:8|confirmed',
            'company_name' => 'required|string|max:45',
            'company_email' => 'required|string|email|max:255|unique:shipping_companies,company_email',
            'company_image' => 'nullable|image|max:2048',
            'cover_image' => 'nullable|image|max:2048',
            'description' => 'nullable|string|max:255',
            'founding_date' => 'required|date_format:Y-m-d',
            'start_day' => 'required|integer|between:1,7',
            'end_day' => 'required|integer|between:1,7|gte:start_day',
            'start_hour' => 'required|date_format:H:i',
            'end_hour' => 'required|date_format:H:i|after:start_hour',
            'shipping_type' => 'required|in:0,1,2',   
            'materials' => 'required|array|min:1',
            'materials.*' => 'integer|exists:transferred_materials,id',
        ];
    }
    public function userData(): array
    {
        return Arr::only($this->validated(), [
            'first_name',
            'last_name',
            'email',
            'phone',
            'user_name',
            'password',
        ]);
    }
    
    public function companyData(): array
    {
        return Arr::only($this->validated() , [
            'company_name',
            'company_email',
            'company_image',
            'cover_image',
            'description',
            'founding_date',
            'start_day',
            'end_day',
            'start_hour',
            'end_hour',
            'shipping_type',
        ]);
    }
    public function companyMaterial(): array
    {
        return Arr::get($this->validated(), 'materials', []);
    }
    public function attributes(): array
    {
        return trans('validation.attributes');
    }
}
