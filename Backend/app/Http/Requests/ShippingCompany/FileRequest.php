<?php

namespace App\Http\Requests\ShippingCompany;

use Illuminate\Foundation\Http\FormRequest;

class FileRequest extends FormRequest
{
   
    public function rules(): array
    {
        return [
            'Commercial_Register' => 'required|file|mimes:pdf,jpg,png,docx|max:20480',
            'License' => 'required|file|mimes:pdf,jpg,png,docx|max:20480',
        ];
    }

    public function attributes(): array
    {
        return trans('validation.attributes');
    }
}
