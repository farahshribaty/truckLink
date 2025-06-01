<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ShipmentRequestItemSeeder extends Seeder
{
    public function run(array $params = []): void
    {
        $shipmentRequestId = $params['shipment_request_id'] ?? null;

        if (!$shipmentRequestId) return;

        $factory = new \Database\Factories\ShipmentRequestItemFactory();

        for ($i = 0; $i < rand(1, 5); $i++) {
            $factory->create([
                'shipment_request_id' => $shipmentRequestId,
            ]);
        }
    }
}
