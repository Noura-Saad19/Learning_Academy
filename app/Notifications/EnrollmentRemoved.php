<?php

namespace App\Notifications;

use App\Models\Course;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * A student came off a course on somebody else's decision.
 *
 * Two people are affected and both are told: the student, whose place is gone,
 * and the trainer, whose roster changed. The trainer is not told about a
 * removal they made themselves, which is why the service that dispatches this
 * leaves the person who did it out of the recipients.
 *
 * A request a student withdraws is not this: they did it, they watched it
 * happen, and a bell for your own action is noise.
 */
class EnrollmentRemoved extends AcademyNotification
{
    public $student;

    public $course;

    /**
     * The name to print for whoever ended the enrolment: an admin's username,
     * or a trainer's name. Null when the academy did not record one.
     *
     * @var string|null
     */
    public $removedBy;

    public function __construct(Student $student, Course $course, ?string $removedBy = null)
    {
        $this->student = $student;
        $this->course = $course;
        $this->removedBy = $removedBy;
    }

    public function via($notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $forTrainer = $notifiable instanceof Trainer;

        return $this->mail()
            ->subject($forTrainer
                ? __('emails.subjects.removed_from_roster', ['course' => $this->course->name])
                : __('emails.subjects.removed', ['course' => $this->course->name]))
            ->view('emails.notifications.enrollment-removed', [
                'student' => $this->student,
                'course' => $this->course,
                'removedBy' => $this->removedBy,
                'forTrainer' => $forTrainer,
            ]);
    }

    public function toArray($notifiable): array
    {
        $forTrainer = $notifiable instanceof Trainer;

        return [
            'kind' => 'enrollment_removed',
            ...$this->title(
                $forTrainer
                    ? 'notifications.enrollment_removed.trainer_title'
                    : 'notifications.enrollment_removed.student_title',
                $forTrainer
                    ? ['student' => $this->student->name, 'course' => $this->course->name]
                    : ['course' => $this->course->name]
            ),
            ...$this->body(
                $forTrainer
                    ? 'notifications.enrollment_removed.trainer_body'
                    : 'notifications.enrollment_removed.student_body',
                $forTrainer
                    ? ['student' => $this->student->name, 'course' => $this->course->name]
                    : ['by' => $this->removedBy ?: __('notifications.enrollment_removed.by_the_academy')]
            ),
            'url' => $forTrainer
                ? route('trainer.courses.show', $this->course->id)
                : route('student.enrollments'),
        ];
    }
}
