<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class AdminRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->user()?->is_super_admin;
    }

    public function rules(): array
    {
        $adminId = $this->route('admin');

        return [
            'name' => 'required|string|max:255',
            'email' => "required|email|unique:admins,email,$adminId",
            'password' => $adminId ? 'nullable|min:6' : 'required|min:6',
            'phone' => 'nullable|string|max:20',
            'is_active' => 'boolean',
        ];
    }
}