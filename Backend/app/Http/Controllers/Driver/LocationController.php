<?php

namespace App\Http\Controllers\Driver;

use App\Events\DriverLocationUpdated;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class LocationController extends Controller
{
    public function update(Request $request)
    {
        $trip = $request->get('trip');

        $request->validate([
            'lat' => 'required|numeric',
            'long' => 'required|numeric',
        ]);

        $lat = $request->lat;
        $long = $request->long;

        Cache::put("trip:{$trip->id}:location", [
            'lat' => $lat,
            'long' => $long,
            'timestamp' => now()->toISOString(),
        ], now()->addHours(2)); 

        $trip->update([
            'lat' => $lat,
            'long' => $long,
        ]);

        broadcast(new DriverLocationUpdated($trip->id, $lat, $long))->toOthers();

        return response()->json([
            'message' => 'Location updated and broadcasted',
            'data' => [
                'trip_id' => $trip->id,
                'lat' => $lat,
                'long' => $long,
                'timestamp' => now()->toISOString(),
            ],
        ]);
    }

    public function current(Request $request)
    {
        $trip = $request->get('trip');

        $location = Cache::get("trip:{$trip->id}:location");

        if (!$location) {
            return response()->json(['message' => 'No location found'], 404);
        }

        return response()->json([
            'trip_id' => $trip->id,
            'location' => $location,
        ]);
    }
}
