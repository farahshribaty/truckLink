<?php

namespace App\Http\Resources\ShippingCompany;

use App\Enums\InvoiceStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'invoice_number'  => $this->invoice_number,
            'shipment_id'     => $this->shipment_id,
            'factory_id'      => $this->factory_id,
            'amount'          => $this->amount,
            'commission_type' => $this->commission_type,
            'commission_value'=> $this->commission_value,
            'status'          => $this->status,
            'status_text'     => InvoiceStatus::getLabel((int)$this->status),
            'issue_date'      => $this->issue_date,
            'due_date'        => $this->due_date,
        ];
    }
}
