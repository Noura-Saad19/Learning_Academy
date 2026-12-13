<?php

namespace App\Mail;

use App\Models\Student;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

class StudentResetPassword extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * How long the signed link stays usable, in minutes. Shorter than the
     * verification link: this one changes a password.
     */
    public const LINK_LIFETIME_MINUTES = 60;

    public $student;

    public function __construct(Student $student)
    {
        $this->student = $student;

        // Written in the reader's language, like every other message to a
        // student. It is set before the message is rendered.
        $this->locale = $student->locale ?: app()->getLocale();
    }

    public function build()
    {
        // Signed and expiring like the verification link, and carrying the hash
        // of the password on the row: setting a new password changes that hash,
        // so the same link cannot be opened twice.
        $url = URL::temporarySignedRoute(
            'student.password.reset',
            now()->addMinutes(self::LINK_LIFETIME_MINUTES),
            [
                'id' => $this->student->getKey(),
                'hash' => $this->student->passwordResetHash(),
            ]
        );

        return $this->from(
                config('mail.from.address') ?: 'no-reply@learningacademy.test',
                config('mail.from.name') ?: 'Learning Academy'
            )
            ->subject(__('emails.subjects.reset_password'))
            ->view('emails.student-reset-password', ['url' => $url]);
    }
}
