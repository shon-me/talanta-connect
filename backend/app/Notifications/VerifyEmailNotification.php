<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class VerifyEmailNotification extends Notification
{
    use Queueable;

    protected $signedUrl;

    /**
     * Create a new notification instance.
     */
    public function __construct($signedUrl)
    {
        $this->signedUrl = $signedUrl;
    }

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
        $data = [
            'name' => $notifiable->name,
            'verificationUrl' => $this->signedUrl,
            'frontendUrl' => rtrim(config('app.frontend_url'), '/'),
            'logoUrl' => rtrim(config('app.frontend_url'), '/').'/talanta-connect-logo.svg',
        ];

        return (new MailMessage)
            ->subject('Verify your Talanta Connect email')
            ->from(config('mail.from.address'), 'Talanta Connect')
            ->view('emails.verify-email', $data)
            ->text('emails.verify-email-text', $data);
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
