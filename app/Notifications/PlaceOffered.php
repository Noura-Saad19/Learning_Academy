<?php

namespace App\Notifications;

use App\Models\Course;
use App\Models\Student;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Carbon;

/**
 * A place opened on a course this student was waiting for, and it is being held
 * for them until the deadline.
 *
 * The deadline is the whole message: the offer is a date, not a hope. It is
 * written in the reader's language and in the reader's own time, because the
 * person reading it is deciding whether they can still take the place.
 */
class PlaceOffered extends AcademyNotification
{
    public $student;

    public $course;

    /**
     * @var Carbon The moment the place stops being held for them.
     */
    public $deadline;

    public function __construct(Student $student, Course $course, Carbon $deadline)
    {
        $this->student = $student;
        $this->course = $course;
        $this->deadline = $deadline;
    }

    public function via($notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return $this->mail()
            ->subject(__('emails.subjects.place_offered', ['course' => $this->course->name]))
            ->view('emails.notifications.place-offered', [
                'student' => $this->student,
                'course' => $this->course,
                'deadline' => $this->deadline->locale(app()->getLocale()),
            ]);
    }

    public function toArray($notifiable): array
    {
        return [
            'kind' => 'waiting_list_offered',
            ...$this->title('notifications.waiting_list.offered_title', ['course' => $this->course->name]),
            ...$this->body('notifications.waiting_list.offered_body', [
                'deadline' => $this->deadline->locale(app()->getLocale())->translatedFormat('j F Y, H:i'),
            ]),
            'url' => route('student.enrollments'),
        ];
    }
}
