<?php

use App\Models\Shipment;
use App\Models\Trip;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('trip.{trip_code}', function ($user, $tripId) {
    return true;
});

// Broadcast::channel('shipment.{trackingNumber}', function ($trackingNumber) {
//     return Shipment::where('tracking_number', $trackingNumber)->exists();
// });

// Broadcast::channel('trip.{tripCode}', function ($driver, $tripCode) {
//     return Trip::where('trip_code', $tripCode)
//         ->where('device_id', $driver->device_id)
//         ->exists();
// });