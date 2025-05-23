<?php

namespace App\Http\Requests\ShippingCompany;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EmployeeRequest extends FormRequest
{
    public function rules(): array
    {
        $userId = (int) $this->route('employeeId');

        if ($this->isUpdateRoute()) {
            return [
                'first_name' => 'sometimes|string|max:255',
                'last_name' => 'sometimes|string|max:255',
                'email' => "sometimes|string|email|max:255|unique:shipping_company_users,email,{$userId}",
                'phone' => ['sometimes','string','regex:/^(09|\+?963)[0-9]{8}$/',
                    Rule::unique('shipping_company_users', 'phone')->ignore($userId),
                ],
                'user_name' => "sometimes|string|max:255|unique:shipping_company_users,user_name,{$userId}",
                'password' => 'sometimes|string|min:8|confirmed',
            ];
        }
        return [
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:shipping_company_users,email',
            'phone' => ['required', 'string', 'regex:/^(09|\+?963)[0-9]{8}$/', 'unique:shipping_company_users,phone'],
            'user_name' => 'required|string|max:255|unique:shipping_company_users,user_name',
            'password' => 'required|string|min:8|confirmed',
        ];
    }

    private function isUpdateRoute(): bool
    {
        return $this->routeIs('employee.update');
    }
    
}
