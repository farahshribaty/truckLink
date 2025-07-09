<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class InvoiceRequest extends FormRequest
{

    public function rules(): array
    {
        return [
            'commission_status' => 'required|in:0,1'
        ];
    }
}
