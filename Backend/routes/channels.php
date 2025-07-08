<?php

use App\Models\Trip;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('private-trip.{PrivateTripCode}', function ($user, $PrivateTripCode) {
    $trip = Trip::where('private_code', $PrivateTripCode)->first();
    if (!$trip) return false;

    return in_array($user->id, [
        $trip->driver_id,
        $trip->shipping_company_id,
    ]);
});

Broadcast::channel('shipment.{trip_code}', function ($user, $tripId) {
    return true;
});