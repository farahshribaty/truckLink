<?php

namespace App\Http\Controllers\Driver;

use Exception;
use App\Enums\TripStatus;
use Illuminate\Http\Request;
use App\Helpers\ResponseHelper;
use App\Services\Driver\TripService;
use App\Http\Requests\UpdateTripStatusRequest;
use App\Http\Resources\ShippingCompany\ShipmentResource;
use App\Http\Resources\ShippingCompany\TripResource;

class TripController
{
    public function __construct(protected TripService $tripService){}

    public function show(Request $request)
    {
        try{
            $trip = $this->tripService->getTrip($request->trip);
            return ResponseHelper::success('messages.trip_fetched' , TripResource::make($trip));
        }catch(Exception $e){
            return ResponseHelper::error('messages.' , $e->getMessage());
        }
    }

    public function tripShipments(Request $request)
    {
        try{
            $trip = $this->tripService->getShipmentsForTrip($request->trip->id);
            return ResponseHelper::success('messages.trips_fetched' , ShipmentResource::collection($trip)->resource);
        }catch(Exception $e){
            return ResponseHelper::error('messages.trips_fetch_failed' , $e->getMessage());
        }
    }

    public function updateStatus(Request $request , UpdateTripStatusRequest $updateRequest)
    {
        try{
            $trip = $this->tripService->updateTripStatus($request->trip , $updateRequest->enum('status' , TripStatus::class) , $updateRequest->checkpoint_id);
            return ResponseHelper::success('messages.trip_updated' , TripResource::make($trip));
        }catch(Exception $e){
            return ResponseHelper::error('messages.trip_status_update_failed' , $e->getMessage());
        }
    }

    public function changeLocation(Request $request)
    {
        try{
            $trip = $this->tripService->updateTripLocation($request->trip ,$request->lat , $request->long);
            return ResponseHelper::success('messages.trip_updated' , $trip->status);
        }catch(Exception $e){
            return ResponseHelper::error('messages.trip_status_update_failed' , $e->getMessage());
        }
    }

    public function getTripView($tripCode, $deviceId)
    {
        return view('test-location', compact('tripCode', 'deviceId'));
    }
}