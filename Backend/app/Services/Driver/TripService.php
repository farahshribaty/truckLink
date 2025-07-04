<?php

namespace App\Services\Driver;

use App\Enums\ShipmentStatus;
use App\Enums\ShippingType;
use App\Enums\TripStatus;
use App\Events\TripLocationUpdated;
use App\Models\Shipment;
use App\Models\Trip;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

use function Laravel\Prompts\error;

class TripService
{
    public function getTrip(Trip $trip)
    {
        return $trip->load('checkpoints','truck','driver','shippingCompany:id,company_name,company_image','startCity','endCity');
    }

    public function getShipmentsForTrip(int $tripId)
    {
        $shipments = Shipment::where('trip_id' , $tripId)->with('acceptedOffer','invoice' ,'shipmentRequest')->get();
        return $shipments;
    }

    public function updateTripStatus(Trip $trip ,TripStatus $newStatus , ?int $checkpointCityId = null): Trip
    {
        DB::transaction(function () use ($trip, $newStatus , $checkpointCityId) {
            $trip->status = $newStatus;
            if ($newStatus === TripStatus::ON_THE_WAY) {
                $trip->start_time = now();
            }
            if ($newStatus === TripStatus::FINISHED) {
                $trip->end_time = now();
            }
            $trip->save();
    
            foreach ($trip->shipments as $shipment) {
                $orderStatus = $this->mapTripStatusToOrderStatus($newStatus, ShippingType::from($trip->type) , $shipment , $checkpointCityId);
                if ($orderStatus) {
                    $shipment->shipment_status = $orderStatus;

                    if ($orderStatus === ShipmentStatus::DELIVERED || $orderStatus === ShipmentStatus::READY_TO_DELIVER) {
                        $shipment->delivered_at = now();
                    }
                    $shipment->save();
                }
            }
        });
    
        return $trip->refresh();
    }
    private function mapTripStatusToOrderStatus(TripStatus $tripStatus, ShippingType $shippingType , $shipment , $checkpointCityId): ?ShipmentStatus
    {
        return match ($tripStatus) {
            TripStatus::PENDING => ShipmentStatus::ASSIGNED_TO_TRIP,
            TripStatus::ON_THE_WAY => ShipmentStatus::ON_THE_WAY,
            TripStatus::AT_CHECKPOINT => match($shippingType) {
                ShippingType::PARTIAL => (
                    $shipment->shipmentRequest->receiver_city_id === $checkpointCityId
                            ? ShipmentStatus::READY_TO_DELIVER
                            : ShipmentStatus::ON_THE_WAY
                ),
                default => ShipmentStatus::ON_THE_WAY,
            },

            TripStatus::FINISHED => match ($shippingType) {
                ShippingType::DOOR_TO_DOOR => ShipmentStatus::DELIVERED,
                ShippingType::PARTIAL => ShipmentStatus::READY_TO_DELIVER,
            },

            TripStatus::CANCELLED => ShipmentStatus::CANCELLED,

            TripStatus::SUSPENDED => ShipmentStatus::SUSPENDED,

            default => null,
        };
    }

    public function updateTripLocation(Trip $trip , float $lat , float $long)
    {
        $trip->update(['lat' => $lat,'long' => $long,]);
        broadcast(new TripLocationUpdated($trip->trip_code, $lat, $long))->toOthers();       
        return $trip;
    }
    
}