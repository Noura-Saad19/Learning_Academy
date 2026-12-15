<?php

namespace App\Notifications;

use App\Models\Course;
use App\Models\Student;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * The place went back because the link ran out, so the request is closed.
 *
 * This is the notice that makes the request something the student can act on
 * again: the place is gone, the request is closed rather than waiting for ever,
 * and asking again gives a fresh link while the site still allows one.
 */
class EnrolmentClosedByExpiry extends AcademyNotification
{
    public $student;

    public $course;

    public function __construct(Student $student, Course $course)
    {
        $this->student = $student;
        $this->course = $course;
    }

    public function via($notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return $this->mail()
            ->subject(__('emails.subjects.enrolment_closed_by_expiry', ['course' => $this->course->displayName()]))
            ->view('emails.notifications.enrolment-closed-by-expiry', [
                'courseName' => $this->course->displayName(),
                'readerName' => $this->student->name,
            ]);
    }

    public function toArray($notifiable): array
    {
        return [
            'kind' => 'enrolment_closed_by_expiry',
            ...$this->title('notifications.enrolment_closed_by_expiry.title', ['course' => $this->course->displayName()]),
            ...$this->body('notifications.enrolment_closed_by_expiry.body'),
            'url' => route('student.enrollments'),
        ];
    }
}
