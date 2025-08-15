<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ShippingCompanyResetPassword extends ResetPassword
{
    use Queueable;
    /**
     * Get the mail representation of the notification.
     */
    public function toMail($notifiable)
    {
        $url = "https://grad-trucklink-shipping-company.8byteslab.com/auth/reset-password?token={$this->token}&email=" . urlencode($notifiable->getEmailForPasswordReset());

        return (new MailMessage)
            ->subject('Reset your password')
            ->line('Click below to reset your password.')
            ->action('Reset Password', $url)
            ->line('If you didn’t request this, no action is needed.');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}
