<?php

namespace App\Services\ShippingCompany;

use App\Enums\CheckPointStatus;
use App\Enums\ShipmentStatus;
use App\Enums\ShippingType;
use App\Enums\TripStatus;
use App\Events\ShipmentStatusChanged;
use App\Events\TripStatusChanged;
use App\Events\TripStatusUpdated;
use App\Filters\ShipmentsFilter;
use App\Filters\TripFilter;
use App\Models\City;
use App\Models\Driver;
use App\Models\Shipment;
use App\Models\ShippingCompany;
use App\Models\Trip;
use App\Models\TripCheckpoint;
use App\Models\Truck;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TripService
{
    public function getAll($company ,TripFilter $filter)
    {
        $trips = Trip::where('shipping_company_id', $company->id)->with('truck','driver','shippingCompany:id,company_name,company_image','startCity','endCity', 'checkpoints.city');
        return $filter->apply($trips)->paginate($filter->perPage());
    }

    public function getOne($company, $id) : Trip
    {
        $trip = Trip::where('shipping_company_id', $company->id)
        ->with('checkpoints','truck','driver','shippingCompany:id,company_name,company_image','startCity','endCity')->find($id);
        if (!$trip) throw new ModelNotFoundException(__('messages.trip_not_found'));
        return $trip;
    }

    public function create($company, array $data)
    {
        return DB::transaction(function () use ($data, $company) {
            $this->validateTripTypeLogic($data, $company);
            $checkpoints = collect($data['checkpoints'] ?? []);
            $data['start_city_id'] = $checkpoints->first();
            $data['end_city_id'] = $checkpoints->last();
            $data['shipping_company_id'] = $company->id;
            $data['status'] = TripStatus::PENDING->value;

            $trip = Trip::create($data);
            
            $trip->truck->is_available = false;
            $trip->truck->save();
            
            $trip->driver->is_available = false;
            $trip->driver->save();

            if ($checkpoints->isNotEmpty()) {
                foreach ($checkpoints as $cp) {
                    TripCheckpoint::create([
                        'city_id' => $cp,
                        'trip_id' => $trip->id,
                    ]);
                }
            }

            foreach ($data['shipments'] as $shipmentId) {
                $shipment = Shipment::where('shipping_company_id', $company->id)->find($shipmentId);

                if(!$shipment){
                    throw ValidationException::withMessages([
                        'shipments' => __('messages.shipment_not_found',['id' => $shipmentId]),
                    ]);
                }
                if ($shipment->trip_id !== null) {
                    throw ValidationException::withMessages([
                        'shipments' => __('messages.shipment_already_assigned'),
                    ]);
                }
                $shipment->update([
                    'trip_id' => $trip->id,
                    'shipment_status' => ShipmentStatus::ASSIGNED_TO_TRIP
                ]);
            }

            $trip->save();
            
            return $trip;
        });
    }

    public function update(Trip $trip, ShippingCompany $company, array $data)
    {
        return DB::transaction(function () use ($trip, $company, $data) {
            if (isset($data['shipments']) && is_array($data['shipments'])) {
                Shipment::where('trip_id', $trip->id)->update(['trip_id' => null]);
    
                foreach ($data['shipments'] as $shipmentId) {
                    $shipment = Shipment::where('shipping_company_id', $company->id)->find($shipmentId);
    
                    if(!$shipment){
                        throw ValidationException::withMessages([
                            'shipments' => __('messages.shipment_not_found',['id' => $shipmentId]),
                        ]);
                    }
                    if ($shipment->trip_id !== null) {
                        throw ValidationException::withMessages([
                            'shipments' => __("messages.shipment_already_assigned", ['id' => $shipmentId]),
                        ]);
                    }
    
                    $shipment->update(['trip_id' => $trip->id]);
                }
            }
    
            if (isset($data['checkpoints']) && is_array($data['checkpoints'])) {
                $trip->checkpoints()->delete(); 
    
                foreach ($data['checkpoints'] as $cityId) {
                    if (!City::find($cityId)) continue;
    
                    $trip->checkpoints()->create([
                        'city_id' => $cityId,
                    ]);
                }
            }

            $trip->update($data);
    
            return $trip;
        });
    }

    public function changeTripStatusWithEffects(ShippingCompany $company , int $tripId ,TripStatus $newStatus , ?int $checkpointId): Trip
    {   
        $trip = $this->getOne($company, $tripId);
        
        DB::transaction(function () use ($trip, $newStatus, $checkpointId) {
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
            
                $orderStatus = $this->mapTripStatusToOrderStatus($newStatus, $oldStatus, $trip, $shipment, $checkpoint);
            
                if ($orderStatus && $shipment->shipment_status !== $orderStatus) {
                    $shipment->shipment_status = $orderStatus;
            
                    if (in_array($orderStatus, [ShipmentStatus::DELIVERED,ShipmentStatus::READY_TO_DELIVER]) && $shipment->delivered_at === null) {
                        $shipment->delivered_at = now();
                    }
                    $shipment->save();
                }
            }

            TripStatusChanged::dispatch($trip, $oldStatus, $newStatus, $checkpoint?->id);
            broadcast(new TripStatusUpdated($trip->private_code,$newStatus->value,$checkpointStatus?->value,$checkpoint?->id,
            $trip->shipments->map->only(['id', 'shipment_status'])->toArray()));
        });

        return $trip->refresh();
    }

    private function mapTripStatusToOrderStatus(TripStatus $tripStatus,TripStatus $oldStatus , Trip $trip, $shipment ,?TripCheckpoint $checkpoint): ?ShipmentStatus
    {
        if ($shipment->status === ShipmentStatus::REACHED_DESTINATION ||$shipment->status === ShipmentStatus::DELIVERED) {
            return null; 
        }
    
        return match ($tripStatus) {
            TripStatus::PENDING => ShipmentStatus::ASSIGNED_TO_TRIP,
            TripStatus::ON_THE_WAY => match($oldStatus) {
                TripStatus::AT_CHECKPOINT => ShipmentStatus::ON_THE_WAY, //leaving the first checkpoint
                default => ShipmentStatus::ON_THE_WAY
            },

            TripStatus::AT_CHECKPOINT => (
                $checkpoint && $shipment->shipmentRequest->receiver_city_id === $checkpoint->city_id
                    ?(
                    $shipment->shipmentRequest->shipping_type === ShippingType::DOOR_TO_DOOR->value
                        ? ShipmentStatus::DELIVERED
                        : ShipmentStatus::REACHED_DESTINATION
                    )
                    : (
                        $this->isFirstCheckpoint($trip, $checkpoint->city_id)
                            ? ShipmentStatus::ASSIGNED_TO_TRIP //keep the shipment status the same at the first checkpoint
                            : ShipmentStatus::ON_THE_WAY
                    )
            ),

            TripStatus::FINISHED => ( $shipment->shipmentRequest->shipping_type === ShippingType::DOOR_TO_DOOR->value 
            ? ShipmentStatus::DELIVERED : ShipmentStatus::REACHED_DESTINATION ),
            TripStatus::CANCELLED => ShipmentStatus::CANCELLED,
            TripStatus::SUSPENDED => ShipmentStatus::SUSPENDED,

            default => null,
        };
        ShipmentStatusChanged::dispatch($trip, $oldStatus, $tripStatus);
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


    public function validateTripTypeLogic(array $data, ShippingCompany $company)
    {
        $tripType = $data['type'];
        $shipmentIds = $data['shipments'] ?? [];
        $checkpointIds = $data['checkpoints'] ?? [];

        $shipments = Shipment::with('shipmentRequest.factoryAddress.city', 'shipmentRequest.receiverCity')
            ->whereIn('id', $shipmentIds)
            ->where('shipping_company_id', $company->id)
            ->get();

        if ($tripType === 0) {
            if (count($shipmentIds) !== 1) {
                throw ValidationException::withMessages([
                    'shipments' => __('messages.trip_type_full_single_shipment'),
                ]);
            }

            if (count($checkpointIds) !== 2) {
                throw ValidationException::withMessages([
                    'checkpoints' => __('messages.trip_type_full_two_checkpoints'),
                ]);
            }

            $shipment = $shipments->first();
            $factoryCityId = optional($shipment->shipmentRequest?->factoryAddress?->city)->id;
            $receiverCityId = optional($shipment->shipmentRequest?->receiverCity)->id;

            if (!in_array($factoryCityId, $checkpointIds) || !in_array($receiverCityId, $checkpointIds)) {
                throw ValidationException::withMessages([
                    'checkpoints' => __('messages.trip_type_full_checkpoints_mismatch'),
                ]);
            }

            } elseif ($tripType === 1) {
                $firstFactoryCityId = optional($shipments->first()?->shipmentRequest?->factoryAddress?->city)->id;

                foreach ($shipments as $shipment) {
                    $factoryCityId = optional($shipment->shipmentRequest?->factoryAddress?->city)->id;
                    $receiverCityId = optional($shipment->shipmentRequest?->receiverCity)->id;

                    if ($factoryCityId !== $firstFactoryCityId) {
                        throw ValidationException::withMessages([
                            'shipments' => __('messages.trip_type_partial_factory_city_mismatch'),
                        ]);
                    }

                    if (!in_array($receiverCityId, $checkpointIds)) {
                        throw ValidationException::withMessages([
                            'checkpoints' => __('messages.trip_type_partial_receiver_checkpoints_missing'),
                        ]);
                    }
                }
            }
    }

    public function validateShipmentsForExistingTrip(Trip $trip, array $shipmentIds, ShippingCompany $company): void
    {
        $currentCheckpoint = $trip->checkpoints()->where('completed', true)->orderByDesc('id')->first() ?? $trip->checkpoints()->orderBy('id')->first();

        if (!$currentCheckpoint) {
            throw ValidationException::withMessages([
                'checkpoints' => __('messages.no_checkpoints_found_for_trip'),
            ]);
        }

        $currentCityId = $currentCheckpoint->city_id;
        $remainingCheckpointCities = $trip->checkpoints()->where('id', '>', $currentCheckpoint->id)->pluck('city_id')->toArray();

        foreach ($shipmentIds as $shipmentId) {
            $shipment = Shipment::where('shipping_company_id', $company->id)->find($shipmentId);

            if (!$shipment) {
                throw ValidationException::withMessages([
                    'shipments' => __('messages.shipment_not_found', ['id' => $shipmentId]),
                ]);
            }

            $originCityId = optional($shipment->shipmentRequest?->factoryAddress)->city_id;
            $destinationCityId = $shipment->shipmentRequest?->receiverCity;

            if ($originCityId !== $currentCityId) {
                throw ValidationException::withMessages([
                    'shipments' => __('messages.shipment_origin_mismatch', ['id' => $shipmentId]),
                ]);
            }

            if (!in_array($destinationCityId, $remainingCheckpointCities)) {
                throw ValidationException::withMessages([
                    'shipments' => __('messages.shipment_destination_invalid', ['id' => $shipmentId]),
                ]);
            }
        }
    }

    public function allShipments($company , int $tripId , ShipmentsFilter $filter)
    {
        $shipments = Shipment::where('shipping_company_id' , $company->id)->where('trip_id' , $tripId)
        ->with('acceptedOffer','invoice' ,'shipmentRequest');

        return $filter->apply($shipments)->paginate($filter->perPage());

    }

    public function getTripDetailsForFactory($tripId , $factoryId)
    {
        $trip = Trip::where('id', $tripId)
        ->whereHas('shipments.shipmentRequest', function ($q) use ($factoryId) {
            $q->where('factory_id', $factoryId);
        })
        ->with(['truck','driver','startCity','endCity','shipments' => function ($q) use ($factoryId) {
            $q->whereHas('shipmentRequest', function ($sub) use ($factoryId) {
                $sub->where('factory_id', $factoryId);
            })->with(['shipmentRequest']);
        }])
        ->first();

        if(!$trip)
        {
            throw new ModelNotFoundException('messages.trip_not_found');
        }
        return $trip;
    }

    public function getTripDetailsForReciver($tripCode)
    {
        $trip = Trip::where('public_code' , $tripCode)->with('checkpoints','truck','driver','shippingCompany:id,company_name,company_image','startCity','endCity')->first();
        if(!$trip)
        {
            throw new ModelNotFoundException('messages.trip_not_found');
        }
        return $trip;
    }

    public function tripShipments(int $tripId , ShipmentsFilter $filter)
    {
        $shipments = Shipment::where('trip_id' , $tripId)->with('acceptedOffer','invoice' ,'shipmentRequest');
        return $filter->apply($shipments)->paginate($filter->perPage());

    }
}