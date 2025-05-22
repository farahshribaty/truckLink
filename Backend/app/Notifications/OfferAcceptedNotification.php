<?php

namespace App\Notifications;

use App\Models\Shipment;
use App\Models\ShippingOffer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\DatabaseMessage;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OfferAcceptedNotification extends Notification
{
     use Queueable;

    public function __construct(
        public ShippingOffer $offer,
        public Shipment $shipment
    ) {}

    public function via($notifiable): array
    {
        return ['database']; // Add 'mail' if needed
    }

    public function toDatabase($notifiable): DatabaseMessage
    {
        return new DatabaseMessage([
            'title' => 'Your offer was accepted!',
            'body' => "Factory accepted your offer for shipment request #{$this->offer->shipment_request_id}.",
            'shipment_id' => $this->shipment->id,
            'offer_id' => $this->offer->id,
        ]);
    }
}
