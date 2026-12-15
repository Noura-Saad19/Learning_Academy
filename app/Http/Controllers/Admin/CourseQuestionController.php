<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourseAnswer;
use App\Models\CourseQuestion;
use App\Notifications\CourseQuestionAnswered;
use Illuminate\Http\Request;

/**
 * The academy moderating the questions on its courses.
 *
 * An admin may hide a question with a reason, put it back, and answer one
 * itself when the trainer has not. The moderation list is the course's own page
 * read from the dashboard: every course, newest question first, hidden ones
 * included so a decision can be taken back.
 */
class CourseQuestionController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', CourseQuestion::class);

        $search = trim((string) $request->query('q', ''));

        $query = CourseQuestion::query()
            ->with(['course:id,name', 'student:id,name', 'answer.trainer:id,name', 'answer.admin:id,username', 'lesson:id,title'])
            ->orderByDesc('id');

        if ($search !== '') {
            $query->where('body', 'like', '%'.$search.'%');
        }

        return view('admin.questions.index', [
            'questions' => $query->paginate(20)->withQueryString(),
            'search' => $search,
        ]);
    }

    public function answer(Request $request, int $question)
    {
        $this->authorize('update', CourseQuestion::class);

        $asked = CourseQuestion::findOrFail($question);

        $data = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:4000'],
        ], [
            'body.required' => __('admin.course_qa.errors.answer_required'),
        ]);

        $answer = $asked->answer ?? new CourseAnswer(['course_question_id' => $asked->id]);
        $answer->fill([
            'body' => $data['body'],
            'trainer_id' => null,
            'admin_id' => optional($request->user('admin'))->getKey(),
        ])->save();

        $asked->load('answer');

        if ($asked->student !== null) {
            $asked->student->notify(
                (new CourseQuestionAnswered($asked))->locale($asked->student->locale ?: config('app.locale'))
            );
        }

        return back()->with('status', __('admin.course_qa.flash.answered'));
    }

    public function hide(Request $request, int $question)
    {
        $this->authorize('update', CourseQuestion::class);

        $asked = CourseQuestion::findOrFail($question);

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ], [
            'reason.required' => __('admin.course_qa.errors.reason_required'),
        ]);

        $asked->forceFill(['hidden_at' => now(), 'hidden_reason' => $data['reason']])->save();

        return back()->with('status', __('admin.course_qa.flash.hidden'));
    }

    public function unhide(int $question)
    {
        $this->authorize('update', CourseQuestion::class);

        CourseQuestion::findOrFail($question)->forceFill(['hidden_at' => null, 'hidden_reason' => null])->save();

        return back()->with('status', __('admin.course_qa.flash.shown'));
    }
}
