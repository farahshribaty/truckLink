<?php

namespace App\Http\Requests\ShippingCompany;

use Illuminate\Foundation\Http\FormRequest;

class StoreShipmentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'shipment_request_id' => ['required', 'exists:shipment_requests,id'],
            'tracking_code' => ['nullable', 'string'],
            'total_weight' => ['nullable', 'numeric'],
            'total_volume' => ['nullable', 'numeric'],
            'payment_status' => ['nullable', 'string', 'in:pending,paid,failed'],
            'shipment_status' => ['nullable', 'string', 'in:pending,in_transit,delivered'],
            'delivered_at' => ['nullable', 'date'],
        ];
    }
}
