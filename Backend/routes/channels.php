<?php

use App\Models\Trip;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Log;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('private-trip.{PrivateTripCode}', function ($user, $PrivateTripCode) {
    $trip = Trip::where('private_code', $PrivateTripCode)->first();
    if (!$trip) return false;
    return $user?->id === $trip->driver_id || $user?->id === $trip->shipping_company_id;
});

Broadcast::channel('shipment.{trip_code}', function ($user, $tripId) {
    return true;
});
// Log::info('AUTH CALLBACK REACHED', [
//     'user_id' => $user->id ?? null,
//     'company_id' => $user->shippingCompany->id ?? null,
//     // 'route_param' => $companyId
// ]);
// Log::info('User inside broadcast route', ['user' => auth()->guard('shipping')->user()]);

Broadcast::channel('market-place.shipping.{companyId}', function ($user, $companyId) {
    // Log::info('farah', [
    //     'user_id' => $user?->id,
    //     'company_id' => $user?->shipping_company_id,
    //     'route_param' => $companyId
    // ]);

    // $user = auth()->guard('shipping')->user();
    return $user instanceof \App\Models\ShippingCompanyUser
        && $user->shippingCompany->id === (int) $companyId;
});

Broadcast::channel('market-place.factory', function ($user) {
    return $user instanceof \App\Models\FactoryUser;
});

Broadcast::channel('market-place.admin', function ($user) {
    return $user instanceof \App\Models\User;
});
