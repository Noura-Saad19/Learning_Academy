<?php

namespace App\Notifications;

use App\Mail\TrainerResetPasswordLink;
use Illuminate\Mail\Mailable;
use Illuminate\Notifications\Notification;

/**
 * The link that lets a trainer set a new password.
 *
 * The mail is the only place the link may travel: it is a one-time token, and a
 * bell row is read on a page a shared or borrowed machine may be sitting on. So
 * the row the bell gets says a reset was asked for and nothing more - no token,
 * no link - and it leads to the page where another one can be asked for.
 *
 * The row is written first and the mail after it, the same order the rest of the
 * academy's notices use, so a mail server that is down still leaves the trainer
 * something to read when they sign in.
 */
class TrainerResetPassword extends Notification
{
    private $token;

    public function __construct(string $token)
    {
        $this->token = $token;
    }

    public function via($notifiable): array
    {
        return ['database', 'mail'];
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

    public function toArray($notifiable): array
    {
        return [
            'kind' => 'trainer_password_reset',
            'title' => __('notifications.trainer_reset.title'),
            // this one does not extend the academy's base notice, so the key is
            // written out rather than taken from the shared helper
            'title_key' => 'notifications.trainer_reset.title',
            'title_params' => [],
            'body' => __('notifications.trainer_reset.body'),
            'body_key' => 'notifications.trainer_reset.body',
            'body_params' => [],
            // Deliberately the request page, not the reset link: the token
            // stays in the email it was sent in.
            'url' => route('trainer.password.request'),
        ];
    }
}
