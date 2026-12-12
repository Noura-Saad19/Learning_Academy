<?php

namespace App\Mail;

use App\Models\Course;
use App\Models\Student;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class NewEnrollmentRequest extends Mailable
{
    use Queueable, SerializesModels;

    public $student;

    public $course;

    public function __construct(Student $student, Course $course)
    {
        $this->student = $student;
        $this->course = $course;
    }

    public function build()
    {
        return $this->subject('New enrollment request: '.$this->course->name)
            ->view('emails.new-enrollment-request');
    }
}
