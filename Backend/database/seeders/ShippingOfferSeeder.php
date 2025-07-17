<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class ShippingOfferSeeder extends Seeder
{
    public function run(array $params = []): void
    {
        $shipmentRequestId = $params['shipment_request_id'] ?? null;

        if (!$shipmentRequestId) return;

        $factory = new \Database\Factories\ShippingOfferFactory();

        for ($i = 0; $i < rand(1, 2); $i++) {
            $factory->create([
                'shipment_request_id' => $shipmentRequestId,
            ]);
        }
    }
}
