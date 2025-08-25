<?php

namespace App\Notifications\Offer;

use App\Models\ShippingOffer;
use App\Notifications\BaseNotification;

class OfferAcceptedNotification extends BaseNotification
{
    public function __construct(ShippingOffer $offer)
    {
        parent::__construct(
            'notifications.offer_accepted_title',       
            [],                                        
            'notifications.offer_accepted_body',       
            ['shipment' => $offer->shipment_request_id], 
            'alert',                                  
            "/offers/{$offer->id}/accept",            
            [
                'offer_id' => $offer->id,
                'shipment_request_id' => $offer->shipment_request_id,
            ]
        );
    }
}
