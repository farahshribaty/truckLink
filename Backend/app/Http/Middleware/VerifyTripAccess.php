<?php

namespace App\Http\Middleware;

use App\Enums\TripStatus;
use App\Helpers\ResponseHelper;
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
            return ResponseHelper::error('Missing credentials',  statusCode:401);
        }

        $trip = Trip::where('private_code', $tripCode)
        // ->whereIn('status', [
        //     TripStatus::PENDING->value,
        //     TripStatus::ON_THE_WAY->value,
        //     TripStatus::AT_CHECKPOINT->value
        // ])
        ->first();

        if (!$trip) {
            return ResponseHelper::error('Invalid trip' , statusCode:403);
        }

        if (!$trip->device_id) {
            $trip->device_id = $deviceId;
            $trip->save();
        } elseif ($trip->device_id !== $deviceId) {
            return ResponseHelper::error('Unauthorized device', statusCode: 403);
        }

        $request->merge(['trip' => $trip]);
        return $next($request);
    }
}
