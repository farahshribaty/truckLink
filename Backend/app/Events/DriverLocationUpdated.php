<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class DriverLocationUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $tripId;
    public $lat;
    public $long;
    public $timestamp;

    public function __construct($tripId, $lat, $long)
    {
        $this->tripId = $tripId;
        $this->lat = $lat;
        $this->long = $long;
        $this->timestamp = now()->toISOString();
        Log::info('Broadcasting location update', [
            'trip_id' => $tripId,
            'lat' => $lat,
            'long' => $long,
        ]);
    }

    public function broadcastOn(): Channel
    {
        return new Channel('trip.' . $this->tripId);
    }

    public function broadcastAs(): string
    {
        return 'location.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'trip_id' => $this->tripId,
            'lat' => $this->lat,
            'long' => $this->long,
            'timestamp' => $this->timestamp,
        ];
    }
}
