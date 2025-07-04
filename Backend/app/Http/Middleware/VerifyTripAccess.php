<?php

namespace App\Http\Middleware;

use App\Enums\TripStatus;
use App\Models\Trip;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyTripAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $tripCode = $request->bearerToken();
        $deviceId = $request->header('X-Device-ID');

        if (!$tripCode || !$deviceId) {
            return response()->json(['message' => 'Missing credentials'], 401);
        }

        $trip = Trip::where('trip_code', $tripCode)
        ->whereIn('status', [
            TripStatus::PENDING->value,
            TripStatus::ON_THE_WAY->value,
            TripStatus::AT_CHECKPOINT->value
        ])->first();

        if (!$trip) {
            return response()->json(['message' => 'Invalid trip'], 403);
        }

        if (!$trip->device_id) {
            $trip->device_id = $deviceId;
            $trip->save();
        } elseif ($trip->device_id !== $deviceId) {
            return response()->json(['message' => 'Unauthorized device'], 403);
        }

        $request->merge([
            'trip' => $trip,
            'socket_auth' => [
                'trip_code' => $tripCode,
                'device_id' => $deviceId
            ],
        ]);
        return $next($request);
    }
}
