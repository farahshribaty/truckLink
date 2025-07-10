<?php

use App\Models\Trip;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Route;
use Pusher\Pusher;

require __DIR__ . '/api/factory.php';
require __DIR__ . '/api/admin.php';
require __DIR__ . '/api/shippingCompany.php';
require __DIR__ . '/api/driver.php';


Route::post('/broadcasting/auth', function (Request $request) {
    if (auth('shipping')->check() || auth('factory')->check()) {
        return Broadcast::auth($request);
    }

    $privateCode = $request->input('channel_name');
    preg_match('/private-trip\.(.+)/', $privateCode, $matches);
    $code = $matches[1] ?? null;

    if (!$code) {
        return response()->json(['message' => 'Invalid channel'], 403);
    }
    
    $trip = Trip::where('private_code', $code)->first();
    if (!$trip) {
        return response()->json(['message' => 'Invalid private code'], 403);
    }

    // Your "user" identifier for Pusher auth
    $userId = 'driver-' . $trip->driver_id;

    // Get Pusher config from broadcast config
    $pusher = new Pusher(
        config('broadcasting.connections.pusher.key'),
        config('broadcasting.connections.pusher.secret'),
        config('broadcasting.connections.pusher.app_id'),
        [
            'cluster' => config('broadcasting.connections.pusher.options.cluster'),
            'useTLS' => true,
        ]
    );

    // This is the channel and socket id from the request (needed for signature)
    $channelName = $request->input('channel_name');
    $socketId = $request->input('socket_id');

    // Generate auth response with shared_secret included
    $authResponse = $pusher->presence_auth($socketId, $channelName, $userId);

    // $authResponse is JSON string — decode it, add 'shared_secret' and return
    $authData = json_decode($authResponse, true);
    $authData['shared_secret'] = base64_encode(random_bytes(32)); // or generate a real secret if needed

    return response()->json($authData);

});

