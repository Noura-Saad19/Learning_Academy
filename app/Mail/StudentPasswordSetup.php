<?php

namespace App\Mail;

use App\Models\Student;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

/**
 * The message that gives a student their way in for the first time.
 *
 * A student the academy writes into the dashboard by hand has no password: the
 * admin never sees one and never types one, so the account is given to its
 * owner through this link instead of through a password written in a message.
 *
 * The link is built like the reset link (signed, expiring, tied to the account)
 * and lasts a day rather than an hour, because it is not a recovery but a first
 * way in. The hash in it covers the password on the row, which is empty now:
 * the moment a password is set the hash no longer matches, so the link works
 * exactly once.
 */
class StudentPasswordSetup extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * How long the signed link stays usable, in minutes.
     */
    public const LINK_LIFETIME_MINUTES = 24 * 60;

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
        $url = URL::temporarySignedRoute(
            'student.password.setup',
            now()->addMinutes(self::LINK_LIFETIME_MINUTES),
            [
                'id' => $this->student->getKey(),
                'hash' => $this->student->passwordSetupHash(),
            ]
        );

        return $this->from(
                config('mail.from.address') ?: 'no-reply@learningacademy.test',
                \App\Support\Academy::mailFromName()
            )
            ->subject(__('emails.subjects.set_password'))
            ->view('emails.student-password-setup', ['url' => $url]);
    }
}
