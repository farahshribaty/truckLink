<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ComplaintReplied extends Notification
{
    use Queueable;

    public function via($notifiable) { return ['database']; }

    public function toArray($notifiable): array
    {
        return [
            'title' => 'تم الرد على شكوى',
            'complaint_id' => $this->complaint->id,
        ];
    }
}
