<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseQuestion;
use App\Notifications\CourseQuestionAsked;
use App\Support\LessonAccess;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * A student's question on a course page.
 *
 * Only a student the academy approved on that course may ask, and the question
 * is public to the course: every approved student on it reads it, and the
 * trainer answers there. There is no private thread between one student and a
 * trainer - that is the shape Noura asked for.
 */
class CourseQuestionController extends Controller
{
    public function store(Request $request, int $course)
    {
        $student = $request->user('student');
        $ownCourse = Course::with('Trainer:id,name')->findOrFail($course);

        // The same question the lesson pages ask: an approved place on this
        // course. Pending and refused get the sentence that says which; a course
        // this student never asked about is a 404, like the lesson pages.
        $refusal = LessonAccess::refusalForCourse($student, $ownCourse->id);

        if ($refusal !== null) {
            abort(LessonAccess::statusFor($refusal), LessonAccess::message($refusal));
        }

        $lessons = $ownCourse->visibleLessons()->pluck('id')->all();

        $data = $request->validate([
            'body' => ['required', 'string', 'min:5', 'max:2000'],
            // A question may point at one lesson, and only at a lesson this
            // student can actually open.
            'lesson_id' => ['nullable', 'integer', Rule::in($lessons)],
        ], [
            'body.required' => __('student.course_qa.errors.body_required'),
            'lesson_id.in' => __('student.course_qa.errors.lesson_not_on_course'),
        ]);

        $question = CourseQuestion::create([
            'course_id' => $ownCourse->id,
            'lesson_id' => $data['lesson_id'] ?? null,
            'student_id' => $student->getKey(),
            'body' => $data['body'],
        ]);

        if ($ownCourse->trainer !== null) {
            $ownCourse->trainer->notify(
                (new CourseQuestionAsked($question))->locale($ownCourse->trainer->locale ?: config('app.locale'))
            );
        }

        return back()->with('status', __('student.course_qa.flash.asked'));
    }
}
