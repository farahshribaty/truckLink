<?php

namespace App\Http\Requests\ShippingCompany;

use Illuminate\Foundation\Http\FormRequest;

class MarketPlaceFilterRequest extends FormRequest
{
    public function prepareForValidation()
    {
        if (is_string($this->materials)) {
            $this->merge([
                'materials' => json_decode($this->materials, true),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'materials' => ['sometimes', 'array'],
            'materials.*' => ['integer', 'exists:transferred_materials,id'],
            'status' => ['sometimes', 'integer', 'in:0,1,2'], 
            'is_express' => ['sometimes', 'boolean'],
            'has_offer' => ['sometimes', 'boolean'],
            'created_from' => ['sometimes', 'date'],
            'created_to' => ['sometimes', 'date', 'after_or_equal:created_from'],
            'from_city_id' => ['sometimes', 'integer', 'exists:cities,id'],
            'to_city_id' => ['sometimes', 'integer', 'exists:cities,id'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'sort' => ['sometimes', 'string', 'in:created_at,status'],
            'order' => ['sometimes', 'in:asc,desc'],
        ];
    }

    public function attributes(): array
    {
        return trans('validation.attributes');
    }
}
