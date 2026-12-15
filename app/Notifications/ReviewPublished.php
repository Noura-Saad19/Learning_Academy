<?php

namespace App\Notifications;

use App\Models\Review;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * The academy published a review the student wrote.
 *
 * A student writes a review and then hears nothing: it waits in a moderation
 * queue that has no page in the student area. This is the answer, and it points
 * at the course page where their words now appear.
 */
class ReviewPublished extends AcademyNotification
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
            ->subject(__('emails.subjects.review_published', ['course' => $this->courseName()]))
            ->view('emails.notifications.review-decided', [
                'review' => $this->review,
                'course' => $this->review->course,
                'published' => true,
            ]);
    }

    public function toArray($notifiable): array
    {
        return [
            'kind' => 'review_published',
            ...$this->title('notifications.review_published.title', ['course' => $this->courseName()]),
            ...$this->body('notifications.review_published.body'),
            // The course page is where the review now is, so that is where the
            // notice leads.
            'url' => route('front.show', [
                $this->review->course->category_id,
                $this->review->course_id,
            ]),
        ];
    }

    private function courseName(): string
    {
        return (string) $this->review->course->name;
    }
}
