<?php

namespace App\Events;

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ShipmentStatusChanged
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Shipment $shipment,
        public ?ShipmentStatus $oldStatus,
        public ShipmentStatus $newStatus,
        public ?int $checkpointId,
    ) {}
}
