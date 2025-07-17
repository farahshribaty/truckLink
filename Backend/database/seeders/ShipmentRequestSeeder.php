<?php

namespace Database\Seeders;

use App\Models\ShipmentRequest;
use App\Models\ShipmentRequestItem;
use App\Models\ShippingOffer;
use Database\Factories\ShipmentRequestFactory;
use Database\Factories\ShipmentRequestItemFactory;
use Database\Factories\ShippingOfferFactory;
use Illuminate\Database\Seeder;

class ShipmentRequestSeeder extends Seeder
{
    public function run(): void
    {
        $shipmentFactory = new ShipmentRequestFactory();
        $itemFactory = new ShipmentRequestItemFactory();
        $offerFactory = new ShippingOfferFactory();

        for ($i = 0; $i < 10; $i++) {
            $shipment = ShipmentRequest::create($shipmentFactory->definition());

            // Add random items (1 to 5)
            for ($j = 0; $j < rand(1, 5); $j++) {
                ShipmentRequestItem::create(array_merge(
                    $itemFactory->definition(),
                    ['shipment_request_id' => $shipment->id]
                ));
            }

            // Add random offers (1 to 3)
            for ($k = 0; $k < rand(1,2); $k++) {
                ShippingOffer::create($offerFactory->definition([
                    'shipment_request' => $shipment,
                    'shipping_company_id' => $shipment->shipping_company_id, // إذا بدك تحدد شركة معينة
                ]));
            }
        }
    }
}
