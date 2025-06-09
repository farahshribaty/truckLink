<?php

namespace App\Http\Requests\Factory;

use Illuminate\Foundation\Http\FormRequest;

class ClarificationReplyRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'shipment_request_id' => 'required|exists:shipment_requests,id',
            'reply' => 'required|string|max:5000',
            'image' => 'nullable|image'
        ];
    }
}
