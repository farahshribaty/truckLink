<?php

namespace App\Listeners;

use App\Events\TripStatusUpdated;
use App\Models\TripStatusLog;

class LogTripStatus
{
    public function handle(TripStatusUpdated $event): void
    {
        TripStatusLog::create([
            'trip_id' => $event->trip->id,
            'status' => $event->status,
            'lat' => $event->lat,
            'long' => $event->long,
            'note' => $event->note,
            'changed_by' => $event->changedBy,
        ]);
    }
}
