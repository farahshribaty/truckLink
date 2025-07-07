<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('trip.{trip_code}', function ($user, $tripId) {
    return true;
});
Broadcast::channel('shipment.{trip_code}', function ($user, $tripId) {
    return true;
});