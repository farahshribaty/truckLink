<?php

namespace App\Listeners;

use App\Events\TripStatusChanged;
use App\Models\TripStatusLog;

class LogTripStatusChange
{
    public function handle(TripStatusChanged $event): void
    {
        TripStatusLog::create([
            'trip_id'            => $event->trip->id,
            'checkpoint_id'      => $event->checkpointId,
            'status'             => $event->newStatus->value,
            'changed_by'         => auth()->id() ?? $event->trip->driver_id,
            'lat'                => $event->trip->lat,
            'long'               => $event->trip->long,
            'device_id'          => $event->trip->device_id,
            'note'               => sprintf('Status changed from %s to %s',$event->oldStatus?->name ?? 'null',$event->newStatus->name)
        ]);
    }
}
