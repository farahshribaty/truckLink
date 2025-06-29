<?php

namespace App\Services\ShippingCompany;

use App\Enums\ShipmentStatus;
use App\Enums\TripStatus;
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

    public function getOne($company, $id)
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
            
            $trip = Trip::create($data);
            Truck::where('id' , $data['truck_id'])->update(['is_available' => false]);
            Driver::where('id' , $data['driver_id'])->update(['is_available' => false]);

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

            $trip->trip_code = 'TR' . str_pad($trip->id, 9, '0', STR_PAD_LEFT);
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

    public function changeAccountStatus($company, $id, $status)
    {
        if (!in_array($status, [0, 1 ,2 ,3 ,4])) {
            throw new \InvalidArgumentException(__('messages.trip_status_invalid'));
        }
        $truck = $this->getOne($company, $id);

        $truck->status = $status;
        $truck->save();

        return strtoupper(TripStatus::getLabel((int)$status));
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
}