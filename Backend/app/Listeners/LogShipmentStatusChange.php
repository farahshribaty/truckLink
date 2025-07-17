<?php

namespace App\Listeners;

use App\Events\ShipmentStatusChanged;
use App\Models\ShipmentStatusLog;


class LogShipmentStatusChange
{
    public function handle(ShipmentStatusChanged $event): void
    {
        ShipmentStatusLog::create([
            'shipment_id' => $event->shipment->id,
            'city_id' => $event->cityId,
            'status' => $event->newStatus->value,
            'lat' => $event->shipment->lat,
            'long' => $event->shipment->long,
            'changed_by' => auth()->id() ?? $event->shipment->trip->driver_id,
            'device_id' => $event->shipment->trip->device_id,
            'note' => sprintf(
                'Status changed from %s to %s',
                $event->oldStatus?->name ?? 'null',
                $event->newStatus->name
            )
        ]);
    }
}
