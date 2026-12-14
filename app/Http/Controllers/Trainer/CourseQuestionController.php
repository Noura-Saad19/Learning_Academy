<?php

namespace App\Http\Controllers\Trainer;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseAnswer;
use App\Models\CourseQuestion;
use App\Notifications\CourseQuestionAnswered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * The trainer answering and moderating their own course's questions.
 *
 * A trainer of another course answers nothing here: the question is looked up
 * inside the course, and the course is looked up through the gate, so another
 * trainer's course and another course's question both answer 404 rather than
 * confirming they exist.
 */
class CourseQuestionController extends Controller
{
    public function answer(Request $request, int $course, int $question)
    {
        $trainer = $request->user('trainer');
        $ownCourse = $this->ownCourse($course);
        $asked = $this->questionOn($ownCourse, $question);

        $data = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:4000'],
        ], [
            'body.required' => __('trainer.course_qa.errors.answer_required'),
        ]);

        // One answer per question. A trainer who corrects themselves edits it,
        // so the course never reads two answers to one question.
        $answer = $asked->answer ?? new CourseAnswer(['course_question_id' => $asked->id]);
        $answer->fill([
            'body' => $data['body'],
            'trainer_id' => $trainer->getKey(),
            'admin_id' => null,
        ])->save();

        $asked->load('answer');

        if ($asked->student !== null) {
            $asked->student->notify(
                (new CourseQuestionAnswered($asked))->locale($asked->student->locale ?: config('app.locale'))
            );
        }

        return back()->with('status', __('trainer.course_qa.flash.answered'));
    }

    /**
     * Hide a question from the course, with the reason kept beside it.
     */
    public function hide(Request $request, int $course, int $question)
    {
        $ownCourse = $this->ownCourse($course);
        $asked = $this->questionOn($ownCourse, $question);

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ], [
            'reason.required' => __('trainer.course_qa.errors.reason_required'),
        ]);

        $asked->forceFill([
            'hidden_at' => now(),
            'hidden_reason' => $data['reason'],
        ])->save();

        return back()->with('status', __('trainer.course_qa.flash.hidden'));
    }

    public function unhide(Request $request, int $course, int $question)
    {
        $ownCourse = $this->ownCourse($course);
        $asked = $this->questionOn($ownCourse, $question);

        $asked->forceFill(['hidden_at' => null, 'hidden_reason' => null])->save();

        return back()->with('status', __('trainer.course_qa.flash.shown'));
    }

    private function ownCourse(int $course): Course
    {
        $ownCourse = Course::findOrFail($course);

        abort_unless(Gate::allows('view', $ownCourse), 404);

        return $ownCourse;
    }

    private function questionOn(Course $course, int $question): CourseQuestion
    {
        return CourseQuestion::where('course_id', $course->id)->findOrFail($question);
    }
}
