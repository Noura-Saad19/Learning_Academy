<?php

namespace App\Mail;

use App\Models\Course;
use App\Models\Student;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class EnrollmentDecision extends Mailable
{
    use Queueable, SerializesModels;

    public $student;

    public $course;

    public $status;

    /**
     * Why the request was rejected, or null when nobody said. An approval
     * never carries one.
     *
     * @var string|null
     */
    public $reason;

    public $reasonEn;

    public $reasonAr;

    public function __construct(Student $student, Course $course, string $status, ?string $reason = null, ?string $reasonEn = null, ?string $reasonAr = null)
    {
        $this->student = $student;
        $this->course = $course;
        $this->status = $status;
        $this->reason = $status === 'reject' ? $reason : null;
        $this->reasonEn = $status === 'reject' ? $reasonEn : null;
        $this->reasonAr = $status === 'reject' ? $reasonAr : null;

        // Written in the reader's language. It is set before the message is
        // rendered, which is what Mailable::send() wraps in this locale.
        $this->locale = $student->locale ?: app()->getLocale();
    }

    public function build()
    {
        $approved = $this->status === 'approve';

        return $this->subject($approved
                ? __('emails.subjects.decision_approved', ['course' => $this->course->name])
                : __('emails.subjects.decision_rejected', ['course' => $this->course->name]))
            ->view('emails.enrollment-decision');
    }
}
