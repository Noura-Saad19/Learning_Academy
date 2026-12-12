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
        // The reader is an admin, so the language is the one the admin chose,
        // not the student's.
        $this->locale = config('app.locale');
    }

    public function build()
    {
        return $this->subject(__('emails.subjects.new_request', ['course' => $this->course->name]))
            ->view('emails.new-enrollment-request');
    }
}
