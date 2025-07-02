<?php

namespace App\Helpers;

use App\Enums\ShipmentStatus;
use App\Models\Factory;
use App\Models\ShippingCompany;
use App\Models\Trip;
use App\Models\TripCheckpoint;
use Database\Factories\InvoiceFactory;
use Database\Factories\ShipmentFactory;
use Database\Factories\ShipmentRequestFactory;
use Database\Factories\ShipmentRequestItemFactory;
use Database\Factories\ShippingOfferFactory;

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
            'type' => 1, // Partial
        ]);
        $trip->trip_code = 'TR' . str_pad($trip->id, 9, '0', STR_PAD_LEFT);
        $trip->save();

        foreach ($checkpoints as $cityId) {
            TripCheckpoint::create([
                'trip_id' => $trip->id,
                'city_id' => $cityId,
            ]);
        }

        self::generateShipmentsForTrip($trip, $checkpoints, $company, $factory, true);

        return $trip;
    }

    public static function createValidFullTripWithShipments(int $endCity, ShippingCompany $company, Factory $factory)
    {
        $trip = \Database\Factories\TripFactory::new()->create([
            'shipping_company_id' => $company->id,
            'start_city_id' => $factory->mainAddress->city_id,
            'end_city_id' => $endCity,
            'type' => 0, // Full (Door to Door)
        ]);

        $trip->trip_code = 'TR' . str_pad($trip->id, 9, '0', STR_PAD_LEFT);
        $trip->save();
        
        TripCheckpoint::create([
            'trip_id' => $trip->id,
            'city_id' => $factory->mainAddress->city_id,
        ]);

        TripCheckpoint::create([
            'trip_id' => $trip->id,
            'city_id' => $endCity,
        ]);

        self::generateShipmentsForTrip($trip, [$endCity], $company, $factory, false);

        return $trip;
    }

    private static function generateShipmentsForTrip(
        Trip $trip,
        array $possibleReceiverCities,
        ShippingCompany $company,
        Factory $factory,
        bool $isPartial
    ) {
        for ($shipmentIndex = 0; $shipmentIndex < 3; $shipmentIndex++) {
            $receiverCity = $isPartial
                ? $possibleReceiverCities[array_rand($possibleReceiverCities)]
                : $possibleReceiverCities[0]; 

            $shipmentRequest = (new ShipmentRequestFactory())->create([
                'factory_id' => $factory->id,
                'receiver_city_id' => $receiverCity,
                'shipping_type' => $trip->type
            ]);

            (new ShipmentRequestItemFactory())->create([
                'shipment_request_id' => $shipmentRequest->id,
            ]);

            $shipment = (new ShipmentFactory())->create([
                'shipment_request_id' => $shipmentRequest->id,
                'shipping_company_id' => $company->id,
                'trip_id' => $trip->id,
                'shipment_status' => ShipmentStatus::ASSIGNED_TO_TRIP,
            ]);

            $invoice = (new InvoiceFactory())->create([
                'shipment_id' => $shipment->id,
                'factory_id' => $factory->id,
            ]);

            $offers = [];

            for ($offerIndex = 0; $offerIndex < rand(2, 5); $offerIndex++) {
                $offers[] = (new ShippingOfferFactory())->create([
                    'shipment_request_id' => $shipmentRequest->id,
                    'shipping_company_id' => $company->id,
                    'status' => 0, 
                ]);
            }

            $acceptedOffer = $offers[array_rand($offers)];
            $acceptedOffer->update(['status' => 1]);
            $shipmentRequest->update(['accepted_offer_id' => $acceptedOffer->id]);
        }
    }
}
