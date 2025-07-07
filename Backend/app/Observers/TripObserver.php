<?php

namespace App\Observers;

use App\Events\TripStatusUpdated;
use App\Models\Trip;

class TripObserver
{
    public function updating(Trip $trip)
    {
        if($trip->isDirty('status')){
            event(
                new TripStatusUpdated(
                    trip: $trip,
                    status: $trip->status->value,
                    lat: $trip->lat,
                    long: $trip->long,
                    cityId: $request->city_id,
                    checkpointId: $request->checkpointCityId,
                    deviceId: $trip->device_id,
                    note: 'Status changed via TripObserver',
                    changedBy: 'system'
                )
            );
        }
    }
}
