<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ComplaintRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'shipment_id' => 'required|exists:shipments,id',
            'type_id' => 'required|exists:complaint_types,id',
            'description' => 'required|string|min:10|max:1000',
        ];
    }
}
