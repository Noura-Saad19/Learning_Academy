<?php

namespace App\Notifications;

use App\Models\Admin;
use App\Models\Review;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * A student wrote a review, and it is waiting for an admin to read it.
 *
 * A review reaches nobody until an admin publishes it, so the queue is the only
 * door between what a student wrote and the course page. Until this notice
 * existed the queue only filled up: an admin had to remember to open it, and a
 * student's words could wait there for days without anyone knowing.
 *
 * Every admin is told, for the same reason a new enrolment request tells every
 * admin: the queue is not one person's inbox, and the academy answers it
 * whoever is signed in that day.
 */
class ReviewAwaitingModeration extends AcademyNotification
{
    public $review;

    public function __construct(Review $review)
    {
        $this->review = $review;
    }

    public function via($notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return $this->mail()
            ->subject(__('emails.subjects.review_awaiting', ['course' => $this->courseName()]))
            ->view('emails.notifications.review-awaiting-moderation', [
                'review' => $this->review,
                'course' => $this->review->course,
                'student' => $this->review->student,
                'readerName' => $notifiable instanceof Admin ? (string) $notifiable->username : '',
            ]);
    }

    public function toArray($notifiable): array
    {
        return [
            'kind' => 'review_awaiting_moderation',
            ...$this->title('notifications.review_awaiting_moderation.title', ['course' => $this->courseName()]),
            ...$this->body('notifications.review_awaiting_moderation.body', [
                'student' => (string) optional($this->review->student)->name,
                'course' => $this->courseName(),
            ]),
            // The queue is where the review is answered, and it opens on the
            // pending tab, which is the list this notice is about.
            'url' => route('admin.reviews.index'),
        ];
    }

    private function courseName(): string
    {
        return (string) optional($this->review->course)->name;
    }
}
