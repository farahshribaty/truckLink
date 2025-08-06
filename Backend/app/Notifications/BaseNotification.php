<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\Fcm\FcmChannel;
use NotificationChannels\Fcm\FcmMessage;
use NotificationChannels\Fcm\Resources\Notification as FcmNotification;

abstract class BaseNotification extends Notification
{
    use Queueable;

    protected string $title;
    protected string $body;
    protected string $type;
    protected ?string $link = null;
    protected array $extraData = [];

    public function __construct(string $title, string $body, string $type = 'alert', string $link = '/', array $extraData = [])
    {
        $this->title = $title;
        $this->body = $body;
        $this->type = $type;
        $this->link = $link;
        $this->extraData = $extraData;
    }

    public function via($notifiable): array
    {
        return ['database', FcmChannel::class];
    }

    public function toArray($notifiable): array
    {
        return [
            'title' => $this->title,
            'body' => $this->body,
            'type' => $this->type,
            'link' => $this->link,
        ];
    }

    public function toFcm($notifiable): FcmMessage
    {
        return (new FcmMessage(
            notification: new FcmNotification(
                title: $this->title,
                body: $this->body
            )
        ))->data(array_merge([
            'type' => $this->type,
            'link' => $this->link,
        ], $this->extraData));
    }
}
