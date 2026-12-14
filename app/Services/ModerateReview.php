<?php

namespace App\Services;

use App\Models\Review;
use App\Notifications\ReviewPublished;
use App\Notifications\ReviewRejected;
use InvalidArgumentException;
use Throwable;

/**
 * Publish or reject a review, and tell the student which it was.
 *
 * Moderation used to be four lines inside the admin controller, which was fine
 * while nothing else happened: the review changed state and the page said so.
 * Now the student has to hear the answer, and a controller is not where an
 * event that another person depends on belongs. The decision is taken here, the
 * notification follows it, and the controller only says what happened.
 *
 * Publishing and rejecting are the same decision with a different answer, and
 * either one can be taken back by the other, so both arrive through decide().
 */
class ModerateReview
{
    /**
     * The review already held this status, so nothing was written and nobody
     * was told. Answering the same button twice is not a second decision.
     */
    public const UNCHANGED = 'unchanged';

    /**
     * The review changed status, and the student was notified.
     */
    public const DECIDED = 'decided';

    /**
     * @param  string|null  $reason  The academy's own words for a refusal, which
     *                               the student reads. Required when refusing -
     *                               the form holds it - and cleared when a refusal
     *                               is taken back by a publication, so a published
     *                               review never carries a reason it was once
     *                               refused for.
     */
    public function decide(Review $review, string $status, ?string $reason = null): string
    {
        if (! in_array($status, [Review::PUBLISHED, Review::REJECTED], true)) {
            throw new InvalidArgumentException('Unknown review decision.');
        }

        $reason = $status === Review::REJECTED ? trim((string) $reason) : null;
        $reason = $reason === '' ? null : $reason;

        if ($review->status === $status && (string) $review->rejection_reason === (string) $reason) {
            return self::UNCHANGED;
        }

        $review->status = $status;
        $review->rejection_reason = $reason;
        $review->save();

        $student = $review->student;

        if ($student === null) {
            return self::DECIDED;
        }

        $notification = $status === Review::PUBLISHED
            ? new ReviewPublished($review)
            : new ReviewRejected($review);

        try {
            $student->notify($notification->locale($student->locale ?: config('app.locale')));
        } catch (Throwable $exception) {
            // The decision stands and the row is written; only the mail path can
            // fail, and only when the queue runs inside the request.
            report($exception);
        }

        return self::DECIDED;
    }
}
