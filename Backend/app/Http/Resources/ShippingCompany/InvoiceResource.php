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
        if ($this->isDetailsRoute($request)) {

            return [
                'id'                        => $this->id,
                'invoice_number'            => $this->invoice_number,
                'shipment_id'               => $this->shipment_id,
                'factory_id'                => $this->factory_id,
                'amount'                    => $this->amount,
                'amount_after_commission'   => $this->amount_after_commission,
                'status'                    => $this->status,
                'status_text'               => InvoiceStatus::getLabel((int)$this->status),
                'commission_type'           => $this->commission_type,
                'commission_value'          => $this->commission_type === 'percentage'? (int) $this->commission_value
                    : (float) $this->commission_value,
                'commission_status'         => $this->commission_status,
                'commission_status_text'    => InvoiceStatus::getLabel((int)$this->commission_status),
                'issue_date'                => $this->issue_date,
                'due_date'                  => $this->due_date,
            ];
        }
        return [
            'amount'                    => $this->amount,
            'amount_after_commission'   => $this->amount_after_commission,
            'status'                    => $this->status,
            'status_text'               => InvoiceStatus::getLabel((int)$this->status),
            'commission_value'          => $this->commission_value,
            'commission_type'           => $this->commission_type,
        ];
    } 
    protected function getAmountAfterCommission(): float
    {
        if ($this->commission_type === 'percentage') {
            return $this->amount - ($this->amount * $this->commission_value / 100);
        }
        return (float) ($this->amount - $this->commission_value);
    }
    private function isDetailsRoute(): bool
    {
        return data_get($this->additional, 'withDetails', false);
    }
}
