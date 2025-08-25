<?php

namespace App\Notifications\Shipment;

use App\Models\Shipment;
use App\Notifications\BaseNotification;

class ShipmentDeliveredNotification extends BaseNotification
{
    public function __construct(Shipment $shipment)
    {
        $titleKey = 'notifications.shipment_delivered_title';
        $titleData = [];

        $bodyKey = 'notifications.shipment_delivered_body';
        $bodyData = [
            'shipment_id' => $shipment->id,
            'tracking_code' => $shipment->tracking_code,
        ];

        $type = 'alert';
        $link = "/shipments/{$shipment->id}";

        parent::__construct($titleKey, $titleData, $bodyKey, $bodyData, $type, $link, [
            'shipment_id' => (string)$shipment->id,
        ]);
    }
}
