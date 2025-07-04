<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class TripLocationUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public $tripCode,
        public float $lat,
        public float $long
    ) {}

    public function broadcastOn(): Channel {
        return new Channel('trip.'.$this->tripCode);
    }

    public function broadcastAs()
    {
        return 'trip.updated';
    }

    public function broadcastWith()
    {
        return [
            'lat' => $this->lat,
            'long' => $this->long,
            'timestamp' => now()->toDateTimeString()
        ];
    }
}
