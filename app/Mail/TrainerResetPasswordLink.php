<?php

namespace App\Mail;

use App\Support\Academy;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * The link that lets a trainer choose a new password.
 *
 * It is sent through the notification channel, but it is written as a mailable
 * so that it wears the same shell as every other message the academy sends,
 * instead of the framework's own grey template.
 */
class TrainerResetPasswordLink extends Mailable
{
    use Queueable, SerializesModels;

    public $url;

    public $expiresInMinutes;

    public function __construct(string $url, int $expiresInMinutes)
    {
        $this->url = $url;
        $this->expiresInMinutes = $expiresInMinutes;
    }

    public function build()
    {
        return $this->subject(__('emails.subjects.trainer_reset', ['academy' => Academy::mailFromName()]))
            ->view('emails.trainer-reset-password');
    }
}
