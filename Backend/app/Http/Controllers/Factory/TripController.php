<?php

namespace App\Http\Controllers\Factory;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Resources\ShippingCompany\TripResource;
use App\Services\ShippingCompany\TripService;
use Exception;
use Illuminate\Http\Request;

class TripController extends Controller
{
    public function __construct(protected TripService $service) {}
    
    public function getTripDetails($tripId) 
    {
        try {
            $factoryId = auth('factory')->user()->factory->id;
            $trip = $this->service->getTripDetailsForFactory($tripId , $factoryId);
            return ResponseHelper::success('messages.trip_fetched' , TripResource::make($trip));
        } catch (Exception $e) {
            return ResponseHelper::error('messages.trip_fetch_failed' , $e->getMessage());
        }
    }
    public function getTripForReciver(Request $request)
    {
        try {
            $tripCode = $request->bearerToken();
            $trip = $this->service->getTripDetailsForReciver($tripCode);
            return ResponseHelper::success('messages.trip_fetched' , TripResource::make($trip));
        } catch (Exception $e) {
            return ResponseHelper::error('messages.trip_fetch_failed' , $e->getMessage());
        }
    }
}
