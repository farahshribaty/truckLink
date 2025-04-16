<?php

namespace App\Notifications;

use App\Models\Factory;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class FactoryVerifiedNotification extends Notification
{
    use Queueable;

    protected $factory;

    /**
     * Create a new notification instance.
     *
     * @param Factory $factory
     * @return void
     */
    public function __construct(Factory $factory)
    {
        $this->factory = $factory;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param mixed $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        // You can return multiple channels: 'mail', 'database', 'broadcast', 'slack', etc.
        return ['mail', 'database'];
    }

    /**
     * Get the mail representation of the notification.
     *
     * @param mixed $notifiable
     * @return \Illuminate\Notifications\Messages\MailMessage
     */
    public function toMail($notifiable)
    {
        $url = url('/factory/dashboard');
        
        return (new MailMessage)
            ->subject('Factory Account Verified')
            ->greeting("Hello {$notifiable->first_name}!")
            ->line("We're pleased to inform you that your factory \"{$this->factory->factory_name}\" has been verified successfully.")
            ->line("You can now access all features of the platform, including creating shipment requests and managing employees.")
            ->action('Go to Dashboard', $url)
            ->line('Thank you for using our application!');
    }

    /**
     * Get the array representation of the notification.
     *
     * @param mixed $notifiable
     * @return array
     */
    public function toArray($notifiable)
    {
        return [
            'factory_id' => $this->factory->id,
            'factory_name' => $this->factory->factory_name,
            'verified_at' => now()->toDateTimeString(),
            'message' => "Your factory \"{$this->factory->factory_name}\" has been verified successfully.",
        ];
    }
}