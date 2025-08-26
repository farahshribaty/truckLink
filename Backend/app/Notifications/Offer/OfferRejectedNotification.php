<?php

namespace App\Notifications\Offer;

use App\Models\ShippingOffer;
use App\Notifications\BaseNotification;

class OfferRejectedNotification extends BaseNotification
{
    public function __construct(ShippingOffer $offer)
    {
        parent::__construct(
            'notifications.offer_rejected_title',       
            [],                                        
            'notifications.offer_rejected_title',       
            ['shipment' => (string) $offer->shipment_request_id],
            'alert',                                  
            "/offers/{$offer->id}/reject",            
            [
                'offer_id' => (string) $offer->id,
                'shipment_request_id' => (string) $offer->shipment_request_id,
            ] 
        );
    }
}
