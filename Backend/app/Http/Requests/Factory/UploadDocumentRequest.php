<?php

namespace App\Http\Requests\Factory;

use Illuminate\Foundation\Http\FormRequest;

class UploadDocumentRequest extends FormRequest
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
            'file' => 'required|file|max:10240', // 10MB max
            'file_type' => 'required|string|in:commercial_record,license,certificate,other',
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
            'file.required' => __('validation.required', ['attribute' => __('validation.attributes.file')]),
            'file.file' => __('validation.file', ['attribute' => __('validation.attributes.file')]),
            'file.max' => __('validation.max.file', ['attribute' => __('validation.attributes.file'), 'max' => 10]),
            'file_type.required' => __('validation.required', ['attribute' => __('validation.attributes.file_type')]),
            'file_type.string' => __('validation.string', ['attribute' => __('validation.attributes.file_type')]),
            'file_type.in' => __('validation.in', ['attribute' => __('validation.attributes.file_type')]),
        ];
    }
}