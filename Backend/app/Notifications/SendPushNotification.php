<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\Fcm\FcmChannel;
use NotificationChannels\Fcm\FcmMessage;
use NotificationChannels\Fcm\Resources\Notification as FcmNotification;

class SendPushNotification extends Notification
{
    use Queueable;

    public function via($notifiable)
    {
        return [FcmChannel::class];
    }

    public function toFcm($notifiable)
    {
        return FcmMessage::create()
            ->setNotification(FcmNotification::create()
                ->setTitle('إشعار تجريبي')
                ->setBody('هذا إشعار اختبار من النظام')
            )
            ->setData([
                'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                'url' => '/notification-redirect',
                'user_id' => (string)$notifiable->id
            ]);
    }

    public function toArray($notifiable)
    {
        return [
            'title' => 'إشعار تجريبي',
            'body' => 'هذا إشعار اختبار من النظام'
        ];
    }
}