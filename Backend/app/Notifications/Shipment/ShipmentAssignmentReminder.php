<?php

namespace App\Notifications\Shipment;

use App\Notifications\BaseNotification;

class ShipmentAssignmentReminder extends BaseNotification
{
    public function __construct(string $orderNumber, string $link = '/shipments')
    {
        parent::__construct(
            'notifications.order_reminder_title',  // title_key
            [],                                   // title_data
            'notifications.order_reminder_body',  // body_key
            ['order' => $orderNumber],            // body_data
            'reminder',
            $link
        );
    }
}
