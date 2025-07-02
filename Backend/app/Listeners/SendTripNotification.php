<?php

namespace App\Listeners;

use App\Events\TripStatusUpdated;
use App\Models\Notification;
use App\Notifications\TripStatusChangedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class SendTripNotification implements ShouldQueue
{
    use InteractsWithQueue;

    public function handle(TripStatusUpdated $event): void
    {
        $trip = $event->trip;
        $status = $event->status;

        $shippingCompany = $trip->shippingCompany;
        if($shippingCompany)
        {
            Notification::send($shippingCompany->user , new TripStatusChangedNotification($trip , $status));
        }

    }
}
