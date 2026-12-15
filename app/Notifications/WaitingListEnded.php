<?php

namespace App\Notifications;

use App\Models\Course;
use App\Models\Student;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * The end of a student's place in a course's queue, for one of two reasons: the
 * offer of a place ran out before they took it, or the academy took them off the
 * queue.
 *
 * Both are told rather than dropped: a place somebody was promised that quietly
 * disappears is worse than a place they were told they lost, and in both cases
 * the student can join the queue again from the course page.
 */
class WaitingListEnded extends AcademyNotification
{
    /** The offer of a place ran out before it was taken. */
    public const LAPSED = 'lapsed';

    /** The academy took the student off the queue. */
    public const REMOVED = 'removed';

    public $student;

    public $course;

    /**
     * @var string LAPSED or REMOVED.
     */
    public $reason;

    public function __construct(Student $student, Course $course, string $reason)
    {
        $this->student = $student;
        $this->course = $course;
        $this->reason = $reason;
    }

    public function via($notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return $this->mail()
            ->subject(__('emails.subjects.waiting_list_ended', ['course' => $this->course->name]))
            ->view('emails.notifications.waiting-list-ended', [
                'student' => $this->student,
                'course' => $this->course,
                'lapsed' => $this->reason === self::LAPSED,
            ]);
    }

    public function toArray($notifiable): array
    {
        $lapsed = $this->reason === self::LAPSED;

        return [
            'kind' => $lapsed ? 'waiting_list_lapsed' : 'waiting_list_removed',
            ...$this->title(
                $lapsed
                    ? 'notifications.waiting_list.lapsed_title'
                    : 'notifications.waiting_list.removed_title',
                ['course' => $this->course->name]
            ),
            ...$this->body(
                $lapsed
                    ? 'notifications.waiting_list.lapsed_body'
                    : 'notifications.waiting_list.removed_body'
            ),
            'url' => $this->course->isArchived()
                ? route('front.homepage')
                : route('front.show', [$this->course->category_id, $this->course->id]),
        ];
    }
}
