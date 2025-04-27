<?php

namespace App\Http\Requests\ShippingCompany;

use Illuminate\Foundation\Http\FormRequest;

class FileRequest extends FormRequest
{
   
    public function rules(): array
    {
        return [
            'file' => 'required|file|mimes:pdf,jpg,png,docx|max:20480',
            'fileType' => 'required|in:0,1,2,3,4'
        ];
    }
}
