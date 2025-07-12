<?php

namespace api;

use App\Events\DriverLocationUpdated;
use App\Http\Controllers\Driver\TripController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Pusher\Pusher;

Route::prefix('driver')->name('driver.trips')->group(function () {
    Route::middleware('verify.trip')->group(function () {
        Route::get('/trip', [TripController::class, 'show']);
        Route::get('/trip/shipments', [TripController::class, 'tripShipments']);
        Route::post('/trip/update-status', [TripController::class, 'updateStatus']);
        Route::post('/trip/update-location', [TripController::class, 'changeLocation']);
    });
    Route::get('/track/{tripCode}/{deviceId}', [TripController::class, 'getTripView']);
    Route::get('/test-pusher', function() {
        $pusher = new Pusher(
            env('PUSHER_APP_KEY'),
            env('PUSHER_APP_SECRET'),
            env('PUSHER_APP_ID'),
            ['cluster' => env('PUSHER_APP_CLUSTER')]
        );
        
        $pusher->trigger('trip.TR000000012', 'trip.updated', [
            'lat' => 24.713655,
            'long' => 46.675355
        ]);
        
        return "Event sent manually!";
    });

    Route::get('/test-broadcast', function() {
        $result = broadcast(new \App\Events\DriverLocationUpdated(
            'TR000000012',
            '1',
            34.5,
            36.3
        ));
        
        return [
            'status' => 'success',
            'result' => $result,
            'channel' => 'trip.TR000000012.device.1'
        ];
    });

    Route::post('location', function(Request $request) {
        event(new DriverLocationUpdated(
            $request->trip->trip_code,
            $request->header('X-Device-ID'),
            $request->lat,
            $request->lng
        ));
        
        return response()->json(['status' => 'Location updated']);
    })->middleware('verify.trip');
});