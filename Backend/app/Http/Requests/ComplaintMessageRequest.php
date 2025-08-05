<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ComplaintMessageRequest extends FormRequest
{

    public function rules(): array
    {
        return [
            'message' => 'required_without:image|string|max:1000',
            'image' => 'nullable|image|max:2048',
        ];
    }
}
