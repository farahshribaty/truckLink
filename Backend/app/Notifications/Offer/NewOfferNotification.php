<?php

namespace App\Notifications\Offer;

use App\Notifications\BaseNotification;

class NewOfferNotification extends BaseNotification
{
    public function __construct(int $offerId)
    {
        $titleKey = 'notifications.new_offer_title';
        $titleData = [];

        $bodyKey = 'notifications.new_offer_body';
        $bodyData = [
            'offer_id' => (string)$offerId,
        ];

        $type = 'alert';
        $link = "/offers/{$offerId}";

        parent::__construct(titleKey: $titleKey,titleData: $titleData, bodyKey: $bodyKey,bodyData: $bodyData,
            type: $type,link: $link,extraData: [
                'offer_id' => (string)$offerId,
            ]
        );
    }
}
