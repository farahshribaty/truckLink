<?php

namespace App\Events;

use App\Enums\TripStatus;
use App\Models\Trip;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TripStatusChanged
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Trip $trip,
        public ?TripStatus $oldStatus,
        public TripStatus $newStatus,
        public ?int $checkpointId,
    ) {}
}
