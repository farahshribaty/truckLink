<?php

namespace App\Http\Requests\ShippingCompany;

use Illuminate\Foundation\Http\FormRequest;

class BranchRequest extends FormRequest
{
    public function rules(): array
    {
        if ($this->isUpdateRoute()) {
            return [
                'shipping_company_id' => ['prohibited'],
                'city_id'       => ['sometimes', 'exists:cities,id'],
                'location'      => ['sometimes', 'string', 'max:255'],
                'lat'           => ['sometimes', 'numeric' , 'between:-90,90'],
                'long'          => ['sometimes', 'numeric' , 'between:-180,180'],
                'phone'         => ['sometimes', 'string', 'max:20'],
                'is_main'       => ['sometimes', 'boolean'],
            ];
        }

        return [
            'branches'           => ['required', 'array'],
            'branches.*.shipping_company_id' => ['prohibited'],
            'branches.*.city_id' => ['required', 'exists:cities,id'],
            'branches.*.location'=> ['required', 'string', 'max:255'],
            'branches.*.lat'     => ['required', 'numeric' , 'between:-90,90'],
            'branches.*.long'    => ['required', 'numeric' , 'between:-180,180'],
            'branches.*.phone'   => ['required', 'string', 'max:20'],
            'branches.*.is_main' => ['sometimes', 'boolean'],
        ];
    }

    private function isUpdateRoute(): bool
    {
        return $this->routeIs('branches.update');
    }
    
    public function attributes(): array
    {
        return trans('validation.attributes');
    }

}
