<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DriverLocationUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public $PrivateTripCode,
        public $PublicTripCode,
        public float $lat,
        public float $long
    ) {}

    public function broadcastOn(): array {
        return [
            new Channel('public-trip.'.$this->PublicTripCode),
            new PrivateChannel('private-trip.'.$this->PrivateTripCode),
        ];
    }

    public function broadcastAs()
    {
        return 'location.updated';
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
