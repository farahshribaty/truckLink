<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateFactoryStatusRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'active_status' => 'required|boolean',
            'notes' => 'nullable|string|max:500',
        ];
    }

    /**
     * Get custom validation messages.
     *
     * @return array
     */
    public function messages()
    {
        return [
            'active_status.required' => __('validation.required', ['attribute' => __('validation.attributes.active_status')]),
            'active_status.boolean' => __('validation.boolean', ['attribute' => __('validation.attributes.active_status')]),
            'notes.string' => __('validation.string', ['attribute' => __('validation.attributes.notes')]),
            'notes.max' => __('validation.max.string', ['attribute' => __('validation.attributes.notes'), 'max' => 500]),
        ];
    }
}