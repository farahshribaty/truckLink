<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminRequest extends FormRequest
{
    public function rules(): array
    {
        $userId = $this->getUserId();
        if($this->isUpdateRoute())
        {
            return [
                'user_name' => "sometimes|string|max:255|unique:users,user_name,$userId",
                'email' => "sometimes|email|unique:users,email,$userId",
                'password' => 'nullable|min:6',
                'phone' => ['sometimes','string','regex:/^(09|\+?963)[0-9]{8}$/',
                    Rule::unique('users', 'phone')->ignore($userId),
                ],  
                'is_active' => 'sometimes|in:0,1',          
            ];
        }
        return [
            'user_name' => "required|string|max:255|unique:users,user_name",
            'email' => "required|email|unique:users,email",
            'password' => 'required|min:6',
            'phone' => ['required','unique:users,phone','string','regex:/^(09|\+?963)[0-9]{8}$/'],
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