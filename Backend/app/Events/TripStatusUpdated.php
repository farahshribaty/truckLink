<?php

namespace App\Events;

use App\Enums\CheckPointStatus;
use App\Models\Trip;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TripStatusUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public string $tripCode,
        public int $status,
        public ?int $checkpointStatus,
        public ?int $checkpointId,
        public array $shipmentsStatus 
    ) {}

    public function broadcastOn(): Channel
    {
        return new Channel('trips.'.$this->tripCode);
    }

    public function broadcastAs(): string
    {
        return 'status.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'status' => $this->status,
            'checkpoint_status' => $this->checkpointStatus,
            'checkpoint_id' => $this->checkpointId,
            'shipments' => $this->shipmentsStatus 
        ];
    }
}
