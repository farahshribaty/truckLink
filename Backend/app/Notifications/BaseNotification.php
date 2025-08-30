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

    protected string $titleKey;
    protected array $titleData;
    protected string $bodyKey;
    protected array $bodyData;
    protected string $type;
    protected ?string $link = null;
    protected array $extraData = [];

    public function __construct(string $titleKey,array $titleData = [],string $bodyKey,array $bodyData = [], string $type = 'alert', string $link = '/', array $extraData = [])
    {
        $this->titleKey = $titleKey;
        $this->titleData = $titleData;
        $this->bodyKey = $bodyKey;
        $this->bodyData = $bodyData;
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
        return array_merge([
            'title_key'  => $this->titleKey,
            'title_data' => $this->titleData,
            'body_key'   => $this->bodyKey,
            'body_data'  => $this->bodyData,
            'type'       => $this->type,
            'link'       => $this->link,
        ], $this->extraData);
    }

    public function toFcm($notifiable): FcmMessage
    {
        return (new FcmMessage(
            notification: new FcmNotification(
                title: __($this->titleKey, $this->titleData),
                body: __($this->bodyKey, $this->bodyData)
            )
        ))->data(array_merge([
            'type' => $this->type,
            'link' => $this->link,
        ], $this->extraData));
    }
}
