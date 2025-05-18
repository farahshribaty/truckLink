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
        ];
    }

    public function attributes(): array
    {
        return [
            'materials' => 'المواد',
            'materials.*' => 'نوع المادة',
        ];
    }
}
