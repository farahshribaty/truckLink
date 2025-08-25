<?php

namespace App\Notifications\Auth;

use App\Notifications\BaseNotification;

class AccountStatusChangedNotification extends BaseNotification
{
    public function __construct(array $data)
    {
        $titleKey = 'notifications.account_status_changed_title';
        $titleData = [
            'status' => $data['new_status'] ?? 'Status'
        ];

        $bodyKey = 'notifications.account_status_changed_body';
        $bodyData = [
            'message' => $data['message'] ?? ''
        ];

        $type = 'system';
        $link = '/profile';

        parent::__construct($titleKey, $titleData, $bodyKey, $bodyData, $type, $link, [
            'new_status' => $data['new_status'] ?? null
        ]);
    }
}
