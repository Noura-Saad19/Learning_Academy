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

    /**
     * @var string|null why the request was rejected, as the academy gave it:
     *                  a reason's key or a sentence somebody typed. Null on an
     *                  approval, which has nothing to explain.
     */
    public $reason;

    public function __construct(Student $student, Course $course, string $status, ?string $reason = null)
    {
        $this->student = $student;
        $this->course = $course;
        $this->status = $status;
        $this->reason = $status === 'reject' ? $reason : null;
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
                'reasonLabel' => $approved
                    ? null
                    : \App\Models\RejectionReason::labelFor(null, null, $this->reason),
            ]);
    }

    public function toArray($notifiable): array
    {
        $approved = $this->status === 'approve';

        return [
            'kind' => $approved ? 'enrollment_approved' : 'enrollment_rejected',
            ...$this->title(
                $approved
                    ? 'notifications.enrollment_decided.approved_title'
                    : 'notifications.enrollment_decided.rejected_title',
                ['course' => $this->course->name]
            ),
            ...$this->body(
                $approved
                    ? 'notifications.enrollment_decided.approved_body'
                    : 'notifications.enrollment_decided.rejected_body'
            ),
            'url' => route('student.enrollments'),
        ];
    }
}
