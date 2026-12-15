<?php

namespace App\Notifications;

use App\Models\Course;
use App\Models\Student;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * A student has not opened a lesson on a course for a while.
 *
 * One short, warm note with one link back to the course, in the student's own
 * language. It offers no discount: a student who stopped is not a price problem,
 * and a code would teach them to wait for one.
 */
class CourseWentQuiet extends AcademyNotification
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
            ->subject(__('emails.subjects.course_went_quiet', ['course' => $this->course->displayName()]))
            ->line(__('notifications.course_went_quiet.mail_line', [
                'name' => $this->student->name,
                'course' => $this->course->displayName(),
            ]))
            ->action(__('notifications.course_went_quiet.action'), route('student.courses.show', ['course' => $this->course->id]))
            ->line(__('notifications.course_went_quiet.mail_footer'));
    }

    public function toArray($notifiable): array
    {
        return [
            'kind' => 'course_went_quiet',
            ...$this->title('notifications.course_went_quiet.title', ['course' => $this->course->displayName()]),
            'url' => route('student.courses.show', ['course' => $this->course->id]),
        ];
    }
}
