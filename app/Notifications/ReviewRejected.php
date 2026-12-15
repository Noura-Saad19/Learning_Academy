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
            ...$this->body(...$this->bodyKey()),
            'url' => route('student.reviews.edit', $this->review->course_id),
        ];
    }

    /**
     * What the notice says. The academy's reason comes with it, because this is
     * the moment the student learns the review was refused: a reason they have
     * to go and find on another page is a reason they will not read.
     */
    private function bodyKey(): array
    {
        $reason = trim((string) $this->review->rejection_reason);

        if ($reason === '') {
            return ['notifications.review_rejected.body', []];
        }

        return ['notifications.review_rejected.body_with_reason', ['reason' => $reason]];
    }

    private function courseName(): string
    {
        return (string) $this->review->course->name;
    }
}
