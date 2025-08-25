<?php

namespace App\Notifications\Auth;

use App\Notifications\BaseNotification;

class UploadDocumentsReminder extends BaseNotification
{
    public function __construct(string $name, string $link = '/profile/documents', string $type = 'reminder')
    {
        parent::__construct(
            'notifications.reminder_title',      
            [],                                 
            'notifications.reminder_body',       
            ['company' => $name],                
            $type,
            $link
        );
    }
}
