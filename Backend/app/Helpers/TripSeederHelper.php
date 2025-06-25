<?php

namespace App\Helpers;

use App\Models\Factory;
use App\Models\ShippingCompany;
use App\Models\Trip;
use App\Models\TripCheckpoint;
use Database\Factories\ShipmentFactory;
use Database\Factories\ShipmentRequestFactory;
use Database\Factories\ShipmentRequestItemFactory;

class TripSeederHelper
{
    public static function createValidPartialTripWithShipments(array $checkpoints, ShippingCompany $company, Factory $factory)
    {
        $startCity = $checkpoints[0];
        $endCity = end($checkpoints);

        $trip = Trip::factory()->create([
            'shipping_company_id' => $company->id,
            'start_city_id' => $startCity,
            'end_city_id' => $endCity,
            'type' => 1,
        ]);

        foreach ($checkpoints as $cityId) {
            TripCheckpoint::create([
                'trip_id' => $trip->id,
                'city_id' => $cityId,
            ]);
        }

        for ($i = 0; $i < 3; $i++) {
            $receiverCity = $checkpoints[array_rand($checkpoints)];
            $shipmentRequest = (new ShipmentRequestFactory())->create
            ([
                'factory_id' => $factory->id,
                'receiver_city_id' => $receiverCity,
            ]);
            
            (new ShipmentRequestItemFactory())->create([
                'shipment_request_id' => $shipmentRequest->id,
            ]);

            $shipment = (new ShipmentFactory())->create
            ([
                'shipment_request_id' => $shipmentRequest->id,
                'shipping_company_id' => $company->id,
                'trip_id' => $trip->id,
            ]);
        }

        return $trip;
    }

    public static function createValidFullTripWithShipments(int $startCity, int $endCity, ShippingCompany $company, Factory $factory)
    {
        $trip = (new \Database\Factories\TripFactory())->create([
            'shipping_company_id' => $company->id,
            'start_city_id' => $startCity,
            'end_city_id' => $endCity,
            'type' => 0, // door to door
        ]);

        TripCheckpoint::create([
            'trip_id' => $trip->id,
            'city_id' => $startCity,
        ]);

        TripCheckpoint::create([
            'trip_id' => $trip->id,
            'city_id' => $endCity,
        ]);

        for ($i = 0; $i < 3; $i++) {
            $shipmentRequest = (new ShipmentRequestFactory())->create([
                'factory_id' => $factory->id,
                'receiver_city_id' => $endCity,
            ]);

            (new ShipmentRequestItemFactory())->create([
                'shipment_request_id' => $shipmentRequest->id,
            ]);

            (new ShipmentFactory())->create([
                'shipment_request_id' => $shipmentRequest->id,
                'shipping_company_id' => $company->id,
                'trip_id' => $trip->id,
            ]);
        }

        return $trip;
    }
}
