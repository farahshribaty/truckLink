<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class MaterialRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Assuming any authenticated user can manage materials
        return Auth::check();
    }
    
    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'name_en' => 'required|string|max:45',
            'name_ar' => 'required|string|max:45',
        ];
    }
    
    /**
     * Get custom validation messages.
     */
    public function messages(): array
    {
        return [
            'name_en.required' => __('messages.material_name_en_required'),
            'name_en.max' => __('messages.material_name_en_too_long'),
            'name_ar.required' => __('messages.material_name_ar_required'),
            'name_ar.max' => __('messages.material_name_ar_too_long'),
        ];
    }
}