<?php

namespace App\Notifications;

use App\Support\OfficeMail;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CitizenRequestReceived extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(public int $requestId, public string $reference) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->mailer(OfficeMail::configure())
            ->subject('New ward office request received')
            ->line('A citizen request has been received by the ward office.')
            ->line('Reference: '.$this->reference)
            ->action('Open private office record', route('admin.requests.show', $this->requestId))
            ->line('Sign in to view the details. This email intentionally contains no citizen personal information.');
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
