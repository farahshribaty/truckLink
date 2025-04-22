<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SendEmployeeNotificationRequest extends FormRequest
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
            'title' => 'required|string|max:255',
            'message' => 'required|string|max:1000',
            'type' => 'nullable|string|max:50',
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
            'title.required' => __('validation.required', ['attribute' => __('validation.attributes.title')]),
            'title.string' => __('validation.string', ['attribute' => __('validation.attributes.title')]),
            'title.max' => __('validation.max.string', ['attribute' => __('validation.attributes.title'), 'max' => 255]),
            'message.required' => __('validation.required', ['attribute' => __('validation.attributes.message')]),
            'message.string' => __('validation.string', ['attribute' => __('validation.attributes.message')]),
            'message.max' => __('validation.max.string', ['attribute' => __('validation.attributes.message'), 'max' => 1000]),
            'type.string' => __('validation.string', ['attribute' => __('validation.attributes.type')]),
            'type.max' => __('validation.max.string', ['attribute' => __('validation.attributes.type'), 'max' => 50]),
        ];
    }
}