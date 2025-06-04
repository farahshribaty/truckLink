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
                'age'                   => 'required|integer',
                'account_status'        => 'required|integer',

            ];
        }
        return [
            'first_name'     => 'required|string|max:255',
            'last_name'      => 'required|string|max:255',
            'phone'          => ['required', 'string', 'regex:/^(09|\+?963)[0-9]{8}$/', 'unique:drivers,phone'],
            'age'            => 'required|integer',
        ];
    }
    private function isUpdateRoute(): bool
    {
        return $this->routeIs('driver.update');
    }
}
