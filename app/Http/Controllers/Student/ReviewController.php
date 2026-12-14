<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Course;
use App\Models\Review;
use App\Models\Setting;
use App\Services\SubmitReview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * A student's own review of a course they were enrolled in.
 *
 * The form lives in the student area, one page per course. A student can only
 * reach a course they were approved for, and only ever sees their own review:
 * the other students' reviews wait for the academy on the admin queue.
 */
class ReviewController extends Controller
{
    public function edit($course_id)
    {
        $student = auth()->guard('student')->user();
        $course = Course::with('Trainer')->findOrFail($course_id);

        $this->ensureApprovedEnrolment($student->id, $course->id);

        $data['course'] = $course;
        $data['review'] = Review::where('student_id', $student->id)
            ->where('course_id', $course->id)
            ->first();

        // A review the academy has decided is the academy's word now, not a
        // draft the student is still working on, so the form is closed to it
        // here as well as in the list: a typed address gets the same answer as
        // a missing button.
        $this->refuseDecided($data['review']);
        $data['Category'] = Category::select('id', 'name')->get();
        $data['setting'] = Setting::select('logo', 'favicon')->first();
        $data['set'] = Setting::first();

        return view('student.reviews.form')->with($data);
    }

    /**
     * Write the review, or replace the one this student already wrote.
     *
     * Either way the review goes back to pending: what an admin published was
     * the words they read, and these are not those words any more.
     */
    public function store(Request $request, $course_id, SubmitReview $reviews)
    {
        $student = auth()->guard('student')->user();
        $course = Course::findOrFail($course_id);

        $this->ensureApprovedEnrolment($student->id, $course->id);

        $this->refuseDecided(Review::where('student_id', $student->id)
            ->where('course_id', $course->id)
            ->first());

        // The enrolment check runs before the fields are looked at, and a
        // student who may not review this course is told so rather than shown
        // a list of validation errors, so the check stays here.
        $data = $request->validate([
            'rating' => 'required|integer|between:1,5',
            'body' => 'required|string|max:2000',
        ], [], [
            'rating' => 'rating',
            'body' => 'review',
        ]);

        // The review and the notice to the admins are one event, so the service
        // that owns the write owns the telling too.
        $review = $reviews->handle($student, $course, (int) $data['rating'], $data['body']);

        $message = $review->wasRecentlyCreated
            ? __('reviews.sent_notice', ['course' => $course->name])
            : __('reviews.saved_notice', ['course' => $course->name]);

        return redirect()->route('student.enrollments')->with('status', $message);
    }

    /**
     * A review the academy has decided cannot be edited at all: not a published
     * one, and not a rejected one either.
     *
     * Editing a published review used to send it back to pending, which took a
     * review the academy had read and put on the site off it without an admin
     * doing anything. Editing a rejected one had the same shape from the other
     * side: a decision was undone by the person it was about. Only a review
     * still waiting for a decision belongs to its writer.
     */
    private function refuseDecided(?Review $review): void
    {
        if ($review === null) {
            return;
        }

        if ($review->status === Review::PUBLISHED) {
            abort(403, __('reviews.published_locked'));
        }

        if ($review->status === Review::REJECTED) {
            abort(403, __('reviews.rejected_locked'));
        }
    }

    /**
     * An approved enrolment is what earns the right to review a course. A
     * request that is still waiting, or one the academy turned down, does not.
     */
    private function ensureApprovedEnrolment($student_id, $course_id): void
    {
        $approved = DB::table('course_student')
            ->where('student_id', $student_id)
            ->where('course_id', $course_id)
            ->where('status', 'approve')
            ->exists();

        abort_unless($approved, 403, __('reviews.enrolment_required'));
    }
}
