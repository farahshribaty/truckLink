<?php

namespace App\Http\Controllers\Admin;

use Exception;
use App\Models\Trip;
use Illuminate\Http\Request;
use App\Filters\TripFilter;
use App\Filters\ShipmentsFilter;
use App\Helpers\ResponseHelper;
use App\Services\ShippingCompany\TripService;
use App\Http\Resources\ShippingCompany\TripResource;
use App\Http\Resources\ShippingCompany\ShipmentResource;

class TripController
{
    public function __construct(protected TripService $tripService) {}

    public function index(Request $request)
    {
        try {
            $filters = new TripFilter($request);
            $trips = Trip::with('truck','driver','shippingCompany:id,company_name,company_image','startCity','endCity', 'checkpoints.city');
            $trips = $filters->apply($trips)->paginate($filters->perPage());
            return ResponseHelper::success('messages.trips_fetched', TripResource::collection($trips)->resource);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.trips_fetch_failed', errors: $e->getMessage());
        }
    }

    public function show($id)
    {
        try {
            $trip = Trip::with('truck','driver','shippingCompany:id,company_name,company_image','startCity','endCity', 'checkpoints.city')->find($id);
            if (!$trip) {
                return ResponseHelper::error('messages.trip_not_found', errors: 'Trip not found');
            }
            return ResponseHelper::success('messages.trip_fetched', new TripResource($trip));
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.trip_fetch_failed', errors: $e->getMessage());
        }
    }

    public function getTripShipments($tripId , Request $request)
    {
        try{
            $filters = new ShipmentsFilter($request);
            $shipments = $this->tripService->tripShipments($tripId , $filters);
            return ResponseHelper::success('messages.shipments_fetched', ShipmentResource::collection($shipments)->resource);
        }catch(Exception $e){
            return ResponseHelper::error('messages.shipments_fetch_failed', errors: $e->getMessage());
        }

    }
} 