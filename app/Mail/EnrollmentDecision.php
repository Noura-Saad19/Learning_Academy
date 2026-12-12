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

    public function __construct(Student $student, Course $course, string $status)
    {
        $this->student = $student;
        $this->course = $course;
        $this->status = $status;
    }

    public function build()
    {
        $approved = $this->status === 'approve';

        return $this->subject($approved
                ? 'Your enrollment in '.$this->course->name.' is approved'
                : 'Your enrollment in '.$this->course->name.' was not approved')
            ->view('emails.enrollment-decision');
    }
}
