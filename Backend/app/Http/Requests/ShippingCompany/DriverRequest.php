<?php

namespace App\Http\Requests\ShippingCompany;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DriverRequest extends FormRequest
{
    public function rules(): array
    {
        $userId = (int) $this->route('driverId');

        if ($this->isUpdateRoute()) {
            return [
                'first_name'            => 'sometimes|string|max:255',
                'last_name'             => 'sometimes|string|max:255',
                'phone'                 => ['sometimes','string','regex:/^(09|\+?963)[0-9]{8}$/',Rule::unique('drivers', 'phone')->ignore($userId)],
                'age'                   => 'sometimes|integer',
                'account_status'        => 'sometimes|integer|in:0,1',
                'national_id'           => ['sometimes','regex:/^[0-9]+$/','max:20',Rule::unique('drivers', 'national_id')->ignore($userId)],

            ];
        }
        return [
            'first_name'     => 'required|string|max:255',
            'last_name'      => 'required|string|max:255',
            'phone'          => ['required', 'string', 'regex:/^(09|\+?963)[0-9]{8}$/', 'unique:drivers,phone'],
            'age'            => 'required|integer',
            'national_id'    => ['required', 'regex:/^[0-9]+$/', 'max:11', 'unique:drivers,national_id'],

        ];
    }
    private function isUpdateRoute(): bool
    {
        return $this->routeIs('driver.update');
    }
}
