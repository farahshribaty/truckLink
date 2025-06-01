<?php

namespace Database\Seeders;

use App\Models\Invoice;
use App\Models\Shipment;
use Database\Factories\InvoiceFactory;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class InvoiceSeeder extends Seeder
{
    public function run(): void
    {
        $shipments = Shipment::has('shipmentRequest.factory')->get();

        $invoiceFactory = new InvoiceFactory();

        foreach ($shipments as $shipment) {
            $invoiceFactory->create([
                'shipment_id' => $shipment->id,
                'factory_id'  => $shipment->shipmentRequest->factory_id,
            ]);
        }
    }
}
