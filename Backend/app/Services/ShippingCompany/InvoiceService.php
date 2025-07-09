<?php

namespace App\Services\ShippingCompany;

use App\Models\Invoice;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class InvoiceService
{
    public function changeInvoiceStatusByCompany($companyId , $invoiceId , $status)
    {
        $invoice = Invoice::where('id', $invoiceId)
        ->whereRelation('shipment', 'shipping_company_id', $companyId)
        ->first();
        
        if(!$invoice)
        {
            throw new ModelNotFoundException('messages.invoice_not_found');
        }
        $invoice->update(['status' => $status]);
        return $invoice;
    }

    public function changeCommissionStatusByAdmin($invoiceId , $commissionStatus)
    {
        $invoice = Invoice::find($invoiceId);
        if(!$invoice)
        {
            throw new ModelNotFoundException('messages.invoice_not_found');
        }
        $invoice->update(['commission_status' => $commissionStatus]);
        return $invoice;
    }
}