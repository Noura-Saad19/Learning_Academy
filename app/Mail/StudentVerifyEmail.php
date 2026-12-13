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
                // The address is MAIL_FROM_ADDRESS when it is set, and the name
                // is the academy's own, with MAIL_FROM_NAME behind it. The
                // fallbacks only exist so a fresh clone can still send.
                config('mail.from.address') ?: 'no-reply@learningacademy.test',
                \App\Support\Academy::mailFromName()
            )
            ->subject(__('emails.subjects.verify'))
            ->view('emails.student-verify', ['url' => $url]);
    }
}
