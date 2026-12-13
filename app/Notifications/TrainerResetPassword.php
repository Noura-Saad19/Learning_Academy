<?php

namespace App\Notifications;

use App\Mail\TrainerResetPasswordLink;
use Illuminate\Mail\Mailable;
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

    public function toMail($notifiable): Mailable
    {
        // Use the configured origin, not the request Host header.
        $url = rtrim(config('app.url'), '/').route('trainer.password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false);

        // A mailable rather than a MailMessage, so the trainer gets the same
        // layout, logo and footer as every other message the academy sends.
        return (new TrainerResetPasswordLink($url, (int) config('auth.passwords.trainers.expire')))
            ->to($notifiable->getEmailForPasswordReset());
    }
}
