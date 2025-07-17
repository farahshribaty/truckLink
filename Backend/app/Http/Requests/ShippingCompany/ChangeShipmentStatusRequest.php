<?php

namespace App\Http\Requests\ShippingCompany;

use Illuminate\Foundation\Http\FormRequest;

class ChangeShipmentStatusRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'shipment_id' => 'required|exists:shipments,id',
            'status' => ['required', 'in:0,1,2,3,4,5,6,7,8'], 
        ];
    }
}
