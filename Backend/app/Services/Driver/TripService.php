<?php

namespace App\Services\Driver;

use App\Enums\CheckPointStatus;
use App\Enums\ShipmentStatus;
use App\Enums\ShippingType;
use App\Enums\TripStatus;
use App\Events\DriverLocationUpdated;
use App\Events\ShipmentStatusChanged;
use App\Events\TripStatusChanged;
use App\Events\TripStatusUpdated;
use App\Models\Shipment;
use App\Models\Trip;
use App\Models\TripCheckpoint;
use App\Notifications\Shipment\ShipmentDeliveredNotification;
use Illuminate\Support\Facades\DB;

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

    public function updateTripStatus(Trip $trip ,TripStatus $newStatus , ?int $checkpointId): Trip
    {
        DB::transaction(function () use ($trip, $newStatus , $checkpointId) {
            $oldStatus = $trip->status;
            $trip->status = $newStatus;
            if ($newStatus === TripStatus::ON_THE_WAY && $trip->start_time === null) {
                $trip->start_time = now();
            }
            if ($newStatus === TripStatus::FINISHED) {
                $trip->end_time = now();
                if ($trip->driver) {
                    $trip->driver->update(['is_available' => true]);
                }
    
                if ($trip->truck) {
                    $trip->truck->update(['is_available' => true]);
                }
            }
            $trip->save();

            $checkpoint = null;
            $checkpointStatus = null;

            if ($checkpointId) {
                $checkpoint = $trip->checkpoints()->where('id', $checkpointId)->first();
                if ($checkpoint) {
                    $checkpointStatus = $this->determineCheckpointStatus($newStatus, $oldStatus);
                    $checkpoint->update(['status' => $checkpointStatus]);

                    if ($checkpointStatus === CheckPointStatus::COMPLETED) {
                        $checkpoint->update(['completed_at' => now()]);
                    }
                }
            }    
    
            foreach ($trip->shipments as $shipment) {
                if (in_array($shipment->shipment_status, [ShipmentStatus::DELIVERED,ShipmentStatus::CANCELLED])) {
                    continue;
                }

                $orderStatus = $this->mapTripStatusToOrderStatus($newStatus, $oldStatus , $trip, $shipment , $checkpoint);
                if ($orderStatus && $shipment->shipment_status !== $orderStatus) {
                    $shipment->shipment_status = $orderStatus;

                    if (in_array($orderStatus, [ShipmentStatus::DELIVERED,ShipmentStatus::READY_TO_DELIVER]) && $shipment->delivered_at === null) {
                        $shipment->delivered_at = now();
                    }
                    $shipment->save();

                    if ($orderStatus === ShipmentStatus::DELIVERED) {
                        $shipment->shipmentRequest?->factory?->user?->notify(new ShipmentDeliveredNotification($shipment));
                    }
                }
            }
            TripStatusChanged::dispatch($trip, $oldStatus, $newStatus , $checkpoint?->id);
            broadcast(new TripStatusUpdated($trip->private_code ,$trip->public_code ,$newStatus->value,$checkpointStatus?->value,$checkpoint?->id,
                $trip->shipments->map->only(['id', 'shipment_status'])->toArray() ));
        });
        return $trip->refresh();
    }

    private function mapTripStatusToOrderStatus(TripStatus $tripStatus,TripStatus $oldStatus , Trip $trip, $shipment ,TripCheckpoint $checkpoint): ?ShipmentStatus
    {
        return match ($tripStatus) {
            TripStatus::PENDING => ShipmentStatus::ASSIGNED_TO_TRIP,
            TripStatus::ON_THE_WAY => match($oldStatus) {
                TripStatus::AT_CHECKPOINT => ShipmentStatus::ON_THE_WAY, //leaving the first checkpoint
                default => ShipmentStatus::ON_THE_WAY
            },

            TripStatus::AT_CHECKPOINT => (
                $checkpoint && $shipment->shipmentRequest->receiver_city_id === $checkpoint->city_id
                    ? ShipmentStatus::REACHED_DESTINATION   
                    : (
                        $this->isFirstCheckpoint($trip, $checkpoint->city_id)
                            ? ShipmentStatus::ASSIGNED_TO_TRIP //keep the shipment status the same at the first checkpoint
                            : ShipmentStatus::ON_THE_WAY
                    )
            ),

            TripStatus::FINISHED => ( $shipment?->shipmentRequest?->shipping_type === ShippingType::DOOR_TO_DOOR->value 
            ? ShipmentStatus::DELIVERED : ShipmentStatus::REACHED_DESTINATION ),
            TripStatus::CANCELLED => ShipmentStatus::CANCELLED,
            TripStatus::SUSPENDED => ShipmentStatus::SUSPENDED,

            default => null,
        };
        ShipmentStatusChanged::dispatch($trip, $oldStatus, $newStatus);
    }

    private function determineCheckpointStatus(TripStatus $newStatus, TripStatus $oldStatus): CheckPointStatus
    {
        return match (true) {
            $newStatus === TripStatus::AT_CHECKPOINT => CheckPointStatus::ARRIVED,
            $oldStatus === TripStatus::AT_CHECKPOINT && $newStatus === TripStatus::ON_THE_WAY => CheckPointStatus::COMPLETED,
            $newStatus === TripStatus::FINISHED => CheckPointStatus::COMPLETED,
            $newStatus === TripStatus::CANCELLED => CheckPointStatus::CANCELLED,
            $newStatus === TripStatus::SUSPENDED => CheckPointStatus::SUSPENDED,
            default => CheckPointStatus::PENDING
        };
    }

    private function isFirstCheckpoint(Trip $trip, int $cityId): bool
    {
        return $trip->checkpoints()->orderBy('id')->first()?->city_id === $cityId;
    }

    public function updateTripLocation(Trip $trip , float $lat , float $long)
    {
        $trip->update(['lat' => $lat,'long' => $long,]);
        broadcast(new DriverLocationUpdated($trip->private_code , $trip->public_code , $lat, $long))->toOthers();       
        return $trip;
    }
    
}