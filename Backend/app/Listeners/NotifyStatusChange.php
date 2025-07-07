<?php

namespace App\Listeners;

use App\Events\ShipmentStatusChanged;
use App\Events\StatusUpdatedEvent;
use App\Events\TripStatusChanged;

class NotifyStatusChange
{
    public function handle($event)
    {
        $channel = match (true) {
            $event instanceof TripStatusChanged => 'trips.'.$event->trip->private_code,
            $event instanceof ShipmentStatusChanged => 'shipment.'.$event->shipment->id,
        };

        broadcast(new StatusUpdatedEvent(
            channel: $channel,
            data: [
                'type' => class_basename($event),
                'old_status' => $event->oldStatus?->value,
                'new_status' => $event->newStatus->value,
                'timestamp' => now()->toDateTimeString()
            ]
        ));
    }
}
