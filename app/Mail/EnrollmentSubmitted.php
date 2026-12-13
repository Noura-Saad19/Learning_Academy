<?php

namespace App\Mail;

use App\Models\Course;
use App\Models\Student;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class EnrollmentSubmitted extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public $student;

    public $course;

    public function __construct(Student $student, Course $course)
    {
        $this->student = $student;
        $this->course = $course;
        $this->locale = $student->locale ?: app()->getLocale();
    }

    public function build()
    {
        return $this->subject(__('emails.subjects.submitted', ['course' => $this->course->name]))
            ->view('emails.enrollment-submitted');
    }
}
