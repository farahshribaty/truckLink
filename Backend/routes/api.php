<?php

use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\Factory\TripController;
use App\Models\Trip;
use App\Models\User;
use App\Notifications\SendPushNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Pusher\Pusher;

require __DIR__ . '/api/factory.php';
require __DIR__ . '/api/admin.php';
require __DIR__ . '/api/shippingCompany.php';
require __DIR__ . '/api/driver.php';

Route::get('receiver/trip', [TripController::class , 'getTripForReciver'])->name('receiver.trip');

Route::post('/custom-broadcasting/auth', function (Request $request) {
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

    $userId = 'driver-' . $trip->driver_id;
    $pusher = new Pusher(
        config('broadcasting.connections.pusher.key'),
        config('broadcasting.connections.pusher.secret'),
        config('broadcasting.connections.pusher.app_id'),
        [
            'cluster' => config('broadcasting.connections.pusher.options.cluster'),
            'useTLS' => true,
        ]
    );

    $channelName = $request->input('channel_name'); 
    $socketId = $request->input('socket_id'); 

    $authResponse = $pusher->socket_auth($channelName , $socketId);
    $authData = json_decode($authResponse, true);
        
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($authData)) {
        return response()->json(['message' => 'Failed to decode auth response'], 500);
    }

    $authData['shared_secret'] = base64_encode(random_bytes(32));
    return response()->json($authData);

});

Route::get('/test-fcm', function () {
    $user = User::find(1); 
    $user->notify(new SendPushNotification());
    return 'Notification sent (check logs)';
});

Route::post('/custom-broadcasting-auth', function (Illuminate\Http\Request $request) {
    $user = Auth::guard('shipping')->user();
    $channelName = $request->channel_name;

    if (!$user || $channelName !== "private-marketPlace.shipping.{$user->shippingCompany->id}") {
        return response()->json(['message' => 'Forbidden'], 403);
    }

    $pusher = new Pusher(
        env('PUSHER_APP_KEY'),
        env('PUSHER_APP_SECRET'),
        env('PUSHER_APP_ID'),
        [
            'cluster' => env('PUSHER_APP_CLUSTER'),
            'useTLS' => true
        ]
    );
    return response($pusher->socket_auth($channelName, $request->socket_id), 200)

    ->header('Content-Type', 'application/json');
});