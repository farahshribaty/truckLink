<?php

namespace App\Http\Requests\ShippingCompany;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function prepareForValidation()
    {
        if (is_string($this->materials)) {
            $this->merge([
                'materials' => json_decode($this->materials, true),
            ]);
        }
    }
    
    public function rules()
    {
        $userId = $this->getUserId();
        $companyId = $this->getCompanyId();

        return [
            'first_name' => 'sometimes|string|max:255',
            'last_name' => 'sometimes|string|max:255',
            'email' => "sometimes|string|email|max:255|unique:shipping_company_users,email,{$userId}",
            'phone' => ['sometimes','string','regex:/^(09|\+?963)[0-9]{8}$/',
                Rule::unique('shipping_company_users', 'phone')->ignore($userId),
            ],
            'user_name' => "sometimes|string|max:255|unique:shipping_company_users,user_name,{$userId}",
            'password' => 'sometimes|string|min:8|confirmed',

            'company_name' => 'sometimes|string|max:45',
            'company_email' => "sometimes|string|email|max:255|unique:shipping_companies,company_email,{$companyId}",
            'company_image' => 'sometimes|image|max:2048',
            'cover_image' => 'sometimes|image|max:2048',
            'description' => 'nullable|string|max:255',
            'founding_date' => 'sometimes|date_format:Y-m-d',
            'start_day' => 'sometimes|integer|between:1,7',
            'end_day' => 'sometimes|integer|between:1,7|gte:start_day',
            'start_hour' => 'sometimes|date_format:H:i',
            'end_hour' => 'sometimes|date_format:H:i|after:start_hour',
            'shipping_type' => 'sometimes|in:0,1,2',
            'materials' => 'sometimes|array|min:1',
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

    public function isAdminRoute(): bool
    {
        return str()->contains($this->path(), 'api/admin/');
    }
    public function getUserId(): ?int
    {
        if ($this->isAdminRoute()) {
            $company = \App\Models\ShippingCompany::find($this->route('companyId'));
            return $company?->user->id;
        }

        return auth()->id();
    }

    public function getCompanyId(): ?int
    {
        if ($this->isAdminRoute()) {
            return (int) $this->route('companyId');
        }

        return auth()->user()->shippingCompany->id ?? null;
    }
}
