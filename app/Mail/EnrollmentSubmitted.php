<?php

namespace App\Mail;

use App\Models\Course;
use App\Models\Payment;
use App\Models\Student;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class EnrollmentSubmitted extends Mailable
{
    use Queueable, SerializesModels;

    public $student;

    public $course;

    /**
     * What is owed for the place, so the student's copy can carry the pay link.
     * It is null only for a request written before payments existed.
     */
    public $payment;

    public function __construct(Student $student, Course $course, ?Payment $payment = null)
    {
        $this->student = $student;
        $this->course = $course;
        $this->payment = $payment ?: $this->paymentFor($student, $course);
        $this->locale = $student->locale ?: app()->getLocale();
    }

    public function build()
    {
        return $this->subject(__('emails.subjects.submitted', ['course' => $this->course->name]))
            ->view('emails.enrollment-submitted');
    }

    /**
     * The payment of this student's request for this course, when the caller
     * did not hand one over.
     */
    private function paymentFor(Student $student, Course $course): ?Payment
    {
        return Payment::where('student_id', $student->id)
            ->where('course_id', $course->id)
            ->orderByDesc('id')
            ->first();
    }
}
