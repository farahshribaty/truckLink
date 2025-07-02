<?php

namespace App\Events;

use App\Models\Trip;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TripStatusUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Trip $trip,
        public int $status,
        public ?float $lat = null,
        public ?float $long = null,
        public ?int $cityId = null,
        public ?int $checkpointId = null,
        public ?string $note = null,
        public ?int $deviceId = null,
        public ?string $changedBy = 'system',
    ) {}

    public function broadcastOn()
    {
        return [
            new PrivateChannel('trip.' . $this->trip->id),
        ];
    }

    public function broadcastWith()
    {
        return [
            'trip_id' => $this->trip->id,
            'trip_code' => $this->trip->trip_code,
            'status' => $this->status,
            'lat' => $this->lat,
            'long' => $this->long,
            'note' => $this->note,
            'device_id' => $this->deviceId,
            'changed_by' => $this->changedBy,
        ];
    }
}
