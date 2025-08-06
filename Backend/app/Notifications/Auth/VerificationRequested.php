<?php

namespace App\Notifications\Auth;

use App\Notifications\BaseNotification;

class VerificationRequested extends BaseNotification
{
    public function __construct(string $name, string $link, string $type = 'Shipping Company')
    {
        $title = __('notifications.verification_title');
        $body = __('notifications.verification_body', [
            'type' => $type,
            'company' => $name,
        ]);

        parent::__construct($title, $body, 'alert', $link);
    }
}
