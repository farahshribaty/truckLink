<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminRequest extends FormRequest
{
    public function rules(): array
    {
        $userId = $this->getUserId();
        $adminId = $this->route('admin');
        if($this->isUpdateRoute())
        {
            return [
                'user_name' => "sometimes|string|max:255|unique:users,user_name,$userId",
                'email' => "sometimes|email|unique:users,email,$userId",
                'password' => $userId ? 'nullable|min:6' : 'required|min:6',
                'phone' => ['sometimes','string','regex:/^(09|\+?963)[0-9]{8}$/',
                    Rule::unique('users', 'phone')->ignore($userId),
                ],  
                'is_active' => 'sometimes|in:0,1',          
            ];
        }
        return [
            'user_name' => "required|string|max:255|unique:users,user_name,$adminId",
            'email' => "required|email|unique:users,email,$adminId",
            'password' => $adminId ? 'nullable|min:6' : 'required|min:6',
            'phone' => "nullable|unique:users,phone,$userId|string|max:20",
        ];
    }
    private function isUpdateRoute(): bool
    {
        return $this->routeIs('admin.update');
    }

    private function getUserId()
    {
        return (int) $this->route('adminId');
    }


}