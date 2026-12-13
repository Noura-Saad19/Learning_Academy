<?php

namespace App\Mail;

use App\Models\Student;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

class StudentVerifyEmail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * How long the signed link stays usable, in minutes.
     */
    public const LINK_LIFETIME_MINUTES = 1440;

    public $student;

    public function __construct(Student $student)
    {
        $this->student = $student;
        $this->locale = $student->locale ?: app()->getLocale();
    }

    public function build()
    {
        $url = URL::temporarySignedRoute(
            'student.verification.verify',
            now()->addMinutes(self::LINK_LIFETIME_MINUTES),
            [
                'id' => $this->student->getKey(),
                'hash' => sha1($this->student->getEmailForVerification()),
            ]
        );

        return $this->from(
                // MAIL_FROM_ADDRESS wins when it is set; the fallback only
                // exists so a fresh clone can send with no mail configuration.
                config('mail.from.address') ?: 'no-reply@learningacademy.test',
                config('mail.from.name') ?: 'Learning Academy'
            )
            ->subject(__('emails.subjects.verify'))
            ->view('emails.student-verify', ['url' => $url]);
    }
}
