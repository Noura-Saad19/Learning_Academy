<?php

namespace App\Notifications;

use App\Models\Review;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * The academy did not publish a review the student wrote.
 *
 * It says so instead of leaving the review in a queue the student cannot see,
 * and it points back at the form: the review is theirs to edit and send again.
 */
class ReviewRejected extends AcademyNotification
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
            ->subject(__('emails.subjects.review_rejected', ['course' => $this->courseName()]))
            ->view('emails.notifications.review-decided', [
                'review' => $this->review,
                'course' => $this->review->course,
                'published' => false,
            ]);
    }

    public function toArray($notifiable): array
    {
        return [
            'kind' => 'review_rejected',
            ...$this->title('notifications.review_rejected.title', ['course' => $this->courseName()]),
            'body' => __('notifications.review_rejected.body'),
            'url' => route('student.reviews.edit', $this->review->course_id),
        ];
    }

    private function courseName(): string
    {
        return (string) $this->review->course->name;
    }
}
