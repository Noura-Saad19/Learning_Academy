<?php

namespace App\Notifications;

use App\Models\Course;
use App\Models\Student;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * The academy answered a request: approved, or turned down.
 *
 * The student reads the answer in the bell as well as in the mail, so a
 * message that lands in a spam folder is not the only place the decision
 * exists.
 */
class EnrollmentDecided extends AcademyNotification
{
    public $student;

    public $course;

    /**
     * @var string "approve" or "reject", the same values the course_student
     *             row holds, so the notice and the record cannot disagree.
     */
    public $status;

    public function __construct(Student $student, Course $course, string $status)
    {
        $this->student = $student;
        $this->course = $course;
        $this->status = $status;
    }

    public function via($notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $approved = $this->status === 'approve';

        return $this->mail()
            ->subject($approved
                ? __('emails.subjects.decision_approved', ['course' => $this->course->name])
                : __('emails.subjects.decision_rejected', ['course' => $this->course->name]))
            ->view('emails.notifications.enrollment-decided', [
                'student' => $this->student,
                'course' => $this->course,
                'approved' => $approved,
            ]);
    }

    public function toArray($notifiable): array
    {
        $approved = $this->status === 'approve';

        return [
            'kind' => $approved ? 'enrollment_approved' : 'enrollment_rejected',
            'title' => $approved
                ? __('notifications.enrollment_decided.approved_title', ['course' => $this->course->name])
                : __('notifications.enrollment_decided.rejected_title', ['course' => $this->course->name]),
            'body' => $approved
                ? __('notifications.enrollment_decided.approved_body')
                : __('notifications.enrollment_decided.rejected_body'),
            'url' => route('student.enrollments'),
        ];
    }
}
