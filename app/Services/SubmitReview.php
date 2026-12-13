<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\Course;
use App\Models\Review;
use App\Models\Student;
use App\Notifications\ReviewAwaitingModeration;
use Throwable;

/**
 * A student writes or replaces their review of a course.
 *
 * The write and the notice belong together, so both happen here rather than in
 * the controller: the review goes back to pending either way - what an admin
 * published was the words they read, and a replacement is not those words - and
 * every admin hears that there is something to read. Nothing is sent to the
 * student: they wrote it, they watched it happen, and a bell for your own
 * action is noise.
 */
class SubmitReview
{
    public function handle(Student $student, Course $course, int $rating, string $body): Review
    {
        $review = Review::firstOrNew([
            'student_id' => $student->id,
            'course_id' => $course->id,
        ]);

        $review->rating = $rating;
        $review->body = trim($body);
        $review->status = Review::PENDING;
        $review->save();

        // The review is saved before anybody is told about it, so a notice can
        // never describe a review that was not written.
        $this->announce($review);

        return $review;
    }

    /**
     * Tell every admin, the way a new enrolment request does: the queue is not
     * one person's inbox, and whoever is signed in that day answers it.
     */
    private function announce(Review $review): void
    {
        foreach (Admin::query()->get(['id', 'email', 'locale']) as $admin) {
            try {
                $admin->notify(
                    (new ReviewAwaitingModeration($review))
                        ->locale($admin->locale ?: config('app.locale'))
                );
            } catch (Throwable $exception) {
                // One admin who cannot be reached must not cost the others their
                // notice, and must not fail a review that is already saved.
                report($exception);
            }
        }
    }
}
