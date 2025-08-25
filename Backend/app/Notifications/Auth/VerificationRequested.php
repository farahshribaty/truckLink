<?php

namespace App\Notifications\Auth;

use App\Notifications\BaseNotification;

class VerificationRequested extends BaseNotification
{
    public function __construct(string $name, string $link, string $type = 'Shipping Company')
    {
        parent::__construct(
            'notifications.verification_title', 
            [],                                  
            'notifications.verification_body',   
            ['type' => $type, 'company' => $name], 
            'alert',
            $link
        );
    }
}
