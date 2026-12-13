<?php

namespace App\Mail;

use App\Models\Course;
use App\Models\Payment;
use App\Models\Student;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class NewEnrollmentRequest extends Mailable
{
    use Queueable, SerializesModels;

    public $student;

    public $course;

    /**
     * What the student owes for this place. The academy reads it as the state
     * of the money: unpaid until the gateway says otherwise.
     */
    public $payment;

    public function __construct(Student $student, Course $course, ?Payment $payment = null)
    {
        $this->student = $student;
        $this->course = $course;
        $this->payment = $payment ?: $this->paymentFor($student, $course);
        // The reader is an admin, so the language is the one the admin chose,
        // not the student's.
        $this->locale = config('app.locale');
    }

    public function build()
    {
        return $this->subject(__('emails.subjects.new_request', ['course' => $this->course->name]))
            ->view('emails.new-enrollment-request');
    }

    private function paymentFor(Student $student, Course $course): ?Payment
    {
        return Payment::where('student_id', $student->id)
            ->where('course_id', $course->id)
            ->orderByDesc('id')
            ->first();
    }
}
