<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Concerns\ValidatesInArea;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Course;
use App\Models\Review;
use App\Models\Setting;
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
    use ValidatesInArea;

    public function edit($course_id)
    {
        $student = auth()->guard('student')->user();
        $course = Course::with('Trainer')->findOrFail($course_id);

        $this->ensureApprovedEnrolment($student->id, $course->id);

        $data['course'] = $course;
        $data['review'] = Review::where('student_id', $student->id)
            ->where('course_id', $course->id)
            ->first();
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
    public function store(Request $request, $course_id)
    {
        $student = auth()->guard('student')->user();
        $course = Course::findOrFail($course_id);

        $this->ensureApprovedEnrolment($student->id, $course->id);

        // The enrolment check runs before the fields are looked at, and a
        // student who may not review this course is told so rather than shown
        // a list of validation errors, so the check stays here.
        $data = $this->validateIn('student', $request, [
            'rating' => 'required|integer|between:1,5',
            'body' => 'required|string|max:2000',
        ], [], [
            'rating' => 'rating',
            'body' => 'review',
        ]);

        $review = Review::firstOrNew([
            'student_id' => $student->id,
            'course_id' => $course->id,
        ]);

        $isUpdate = $review->exists;

        $review->rating = (int) $data['rating'];
        $review->body = trim($data['body']);
        $review->status = Review::PENDING;
        $review->save();

        $message = $isUpdate
            ? __('reviews.saved_notice', ['course' => $course->name])
            : __('reviews.sent_notice', ['course' => $course->name]);

        return redirect()->route('student.enrollments')->with('student_status', $message);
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
