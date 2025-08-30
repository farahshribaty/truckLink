<?php

namespace App\Notifications\ShipmentRequest;

use App\Models\ShipmentRequest;
use App\Notifications\BaseNotification;

class ShipmentRequestCreatedNotification extends BaseNotification
{
    public function __construct(ShipmentRequest $shipmentRequest)
    {
        $titleKey = 'notifications.shipment_request_created_title';
        $bodyKey = 'notifications.shipment_request_created_body';

        $bodyData = [
            'shipment_request_id' => $shipmentRequest->id,
            'factory_name' => $shipmentRequest->factory?->factory_name ?? 'Unknown',
        ];

        $link = "/shipment-requests/{$shipmentRequest->id}";
        $type = 'alert';

        parent::__construct($titleKey, [], $bodyKey, $bodyData, $type, $link, [
            'shipment_request_id' => (string)$shipmentRequest->id
        ]);
    }
}
