<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TrainerResetPassword extends Notification
{
    private $token;

    public function __construct(string $token)
    {
        $this->token = $token;
    }

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        // Use the configured origin, not the request Host header.
        $url = rtrim(config('app.url'), '/').route('trainer.password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false);

        return (new MailMessage)
            ->subject('Set your Learning Academy trainer password')
            ->line('A password link was requested for your trainer account.')
            ->action('Set trainer password', $url)
            ->line('This link expires in '.config('auth.passwords.trainers.expire').' minutes and can be used once.')
            ->line('If you did not expect this email, you can ignore it.');
    }
}
