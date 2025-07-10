<?php

use App\Models\Trip;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Route;

require __DIR__ . '/api/factory.php';
require __DIR__ . '/api/admin.php';
require __DIR__ . '/api/shippingCompany.php';
require __DIR__ . '/api/driver.php';


Route::post('/broadcasting/auth', function (Request $request) {
    if (auth('shipping')->check() || auth('factory')->check()) {
        return Broadcast::auth($request);
    }

    $privateCode = $request->input('channel_name'); // like: private-trip.TR-5554-igJv
    preg_match('/private-trip\.(.+)/', $privateCode, $matches);
    $code = $matches[1] ?? null;

    if (!$code) {
        return response()->json(['message' => 'Invalid channel'], 403);
    }
    
    $trip = Trip::where('private_code', $code)->first();
    if (!$trip) {
        return response()->json(['message' => 'Invalid private code'], 403);
    }

    $user = new class {
        public $id;
        public $info;

        public function __construct($id, $info) {
            $this->id = $id;
            $this->info = $info;
        }

        public function getAuthIdentifier() {
            return $this->id;
        }

        public function toArray() {
            return $this->info;
        }
    };

    $userObj = new $user('driver-' . $trip->driver_id, ['type' => 'driver']);

    return Broadcast::auth($request, $userObj);

});

