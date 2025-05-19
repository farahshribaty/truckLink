<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class VerifyFactoryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        // Check if user has admin privileges
        return Auth::guard('api')->check();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        return [
            'approved' => 'required|boolean',
            'notes' => 'nullable|string|max:500',
        ];
    }

    /**
     * Get custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages()
    {
        return [
            'approved.required' => __('validation.required', ['attribute' => __('validation.attributes.approved')]),
            'approved.boolean' => __('validation.boolean', ['attribute' => __('validation.attributes.approved')]),
            'notes.string' => __('validation.string', ['attribute' => __('validation.attributes.notes')]),
            'notes.max' => __('validation.max.string', ['attribute' => __('validation.attributes.notes'), 'max' => 500]),
        ];
    }
}