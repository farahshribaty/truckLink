<?php

namespace App\Http\Requests\ShippingCompany;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class DriverRequest extends FormRequest
{
    public function rules(): array
    {
        $userId = (int) $this->route('driverId');

        if ($this->isUpdateRoute()) {
            return [
                'first_name'            => 'sometimes|string|max:255',
                'last_name'             => 'sometimes|string|max:255',
                'phone'                 => ['sometimes','string','regex:/^(09[0-9]{8}|(\+?963)[0-9]{9})$/',Rule::unique('drivers', 'phone')->ignore($userId)],
                'age'                   => 'sometimes|integer',
                'account_status'        => 'sometimes|integer|in:0,1',
                'national_id'           => ['sometimes','regex:/^[0-9]+$/','max:20',Rule::unique('drivers', 'national_id')->ignore($userId)],

            ];
        }
        return [
            'first_name'     => 'required|string|max:255',
            'last_name'      => 'required|string|max:255',
            'phone'          => ['required', 'string', 'regex:/^(09[0-9]{8}|(\+?963)[0-9]{9})$/', 'unique:drivers,phone'],
            'age'            => 'required|integer',
            'national_id'    => ['required', 'regex:/^[0-9]+$/', 'max:11', 'unique:drivers,national_id'],

        ];
    }

    protected function prepareForValidation()
    {
        if ($this->has('phone')) {
            $original = $this->input('phone');
            $normalized = $this->normalizePhone($original);
            $this->merge(['phone' => $normalized]);
        }
    }

    protected function normalizePhone($phone)
    {
        $cleaned = preg_replace('/[^0-9+]/', '', $phone);
        
        if (preg_match('/^09(\d{8})$/', $cleaned)) {
            return '+963' . substr($cleaned, 1);
        }
        if (preg_match('/^963(\d{9})$/', $cleaned)) {
            return '+' . $cleaned;
        }
        if (preg_match('/^\+963\d{9}$/', $cleaned)) {
            return $cleaned;
        }
    }

    private function isUpdateRoute(): bool
    {
        return $this->routeIs('driver.update');
    }
}
