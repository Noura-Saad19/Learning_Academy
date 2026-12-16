<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Student;
use App\Support\CourseProgress;
use App\Support\Certificates;
use App\Support\LessonAccess;
use Illuminate\Http\Request;

/**
 * The student's side of a course: the lessons in order, one lesson at a time,
 * and what they have done with each of them.
 *
 * Every page and every action here is behind the same question, and it is asked
 * in one place (App\Support\LessonAccess): is this student's enrolment in this
 * course approved? A request still waiting, a rejection and a student who never
 * asked are three different answers to a student and the same answer to the
 * site, which is that there is nothing here for them yet.
 *
 * A student who never asked about the course is answered with a 404, the same
 * answer a trainer gets for somebody else's course. The three states where the
 * student does have a relationship with the course - a request waiting, a
 * refusal, a lesson the trainer has not published - are 403 with the sentence
 * that says which one it is, because that page is the only place the student is
 * told what happened to their request.
 */
class LessonController extends Controller
{
    /**
     * One course, with the lessons this student may open, in the trainer's
     * order, and what they have done with each of them.
     */
    public function course(Request $request, int $course)
    {
        $student = $request->user('student');
        $ownCourse = Course::with('Trainer:id,name')->findOrFail($course);

        $this->allow($student, LessonAccess::refusalForCourse($student, $ownCourse->id));

        // A student whose payment came through before the academy answered is
        // inside the course with their request still open. The page says so: the
        // lessons are theirs, the place is not confirmed yet.
        $awaitingApproval = LessonAccess::awaitingApproval($student, $ownCourse->id);

        $lessons = $ownCourse->visibleLessons()->get();

        // One query for the whole list rather than one per lesson: a course with
        // forty lessons is forty questions the page does not need to ask.
        $progress = LessonProgress::query()
            ->where('student_id', $student->getKey())
            ->whereIn('lesson_id', $lessons->pluck('id'))
            ->get()
            ->keyBy('lesson_id');

        // The same rows, counted: the heading and the bar the student reads
        // first, and the per-lesson marks below them, cannot disagree.
        $summary = CourseProgress::summary($ownCourse, $student, $lessons, $progress->values());

        // The course's questions, in the order they were asked. A hidden one is
        // shown to the student who asked it, so they are not left wondering
        // where their question went; everybody else stops seeing it.
        $questions = \App\Models\CourseQuestion::with([
            'student:id,name',
            'lesson:id,title',
            'answer.trainer:id,name',
            'answer.admin:id,username',
        ])
            ->where('course_id', $ownCourse->id)
            ->where(function ($query) use ($student) {
                $query->whereNull('hidden_at')->orWhere('student_id', $student->getKey());
            })
            ->orderBy('id')
            ->get();

        return view('student.lessons.course', [
            'course' => $ownCourse,
            'questions' => $questions,
            'lessons' => $lessons,
            'progress' => $progress,
            'summary' => $summary,
            'unopenedCount' => $lessons->reject(fn (Lesson $lesson) => $progress->has($lesson->id))->count(),
            // The certificate this course has earned them, when there is one and
            // the course is still finished: a course that grew past its
            // certificate is not a finished course, and the page must not say it
            // is. The student's own certificate list is where an older paper is
            // found once that happens.
            'certificate' => $summary['complete'] ? Certificates::current($student, $ownCourse) : null,
            'awaitingApproval' => $awaitingApproval,
        ]);
    }

    /**
     * One lesson, the record that this student has opened it, and what they have
     * done with it so far.
     *
     * The open is written on this page load rather than by a button, because
     * reading is what the student came to do and a "mark as read" button would be
     * a second action for the same fact. Finishing it is a separate fact and has
     * its own action: opening a page is not evidence of having read it, and a
     * certificate is not issued on evidence of that kind.
     */
    public function show(Request $request, int $lesson)
    {
        $student = $request->user('student');
        $model = Lesson::with('course:id,name,trainer_id', 'course.Trainer:id,name')->findOrFail($lesson);

        $this->allow($student, LessonAccess::refusal($student, $model));

        $progress = $this->recordOpen($student, $model);
        $progress->save();

        // The lessons either side of this one, so a student can read a course in
        // order without going back to the list between every lesson.
        $siblings = $model->course->visibleLessons()->get(['id', 'title', 'position']);
        $index = $siblings->search(fn ($sibling) => $sibling->id === $model->id);

        return view('student.lessons.show', [
            'lesson' => $model,
            'course' => $model->course,
            'previous' => $index === false ? null : $siblings->get($index - 1),
            'next' => $index === false ? null : $siblings->get($index + 1),
            'progress' => $progress,
        ]);
    }

    /**
     * The student says they have finished this lesson.
     *
     * This is the fact a certificate will be issued on, so it is written here and
     * nowhere else: no page view, no watched share and no trainer can set it. A
     * second press, or a form sent twice, says the same thing twice and changes
     * nothing the second time.
     */
    public function complete(Request $request, int $lesson)
    {
        $student = $request->user('student');
        $model = Lesson::findOrFail($lesson);

        $this->allow($student, LessonAccess::refusal($student, $model));

        $progress = $this->recordOpen($student, $model);

        // A lesson with a video has to be watched before it counts as finished.
        // Refused here, on the server, so hiding the button is not the rule: the
        // address itself answers the same way.
        if (! $progress->isComplete() && ! $this->watchedEnough($model, $progress)) {
            $needed = (int) $model->course->completion_threshold;

            return redirect()->route('student.lessons.show', $model->id)
                ->with('error', __('student.lessons.flash.watch_first', ['percent' => $needed]));
        }

        if (! $progress->isComplete()) {
            $progress->completed_at = now();
            $progress->save();
        }

        return redirect()->route('student.lessons.show', $model->id)
            ->with('status', __('student.lessons.flash.completed'));
    }

    /**
     * Whether the student has watched as much of this lesson as the course asks.
     *
     * Only an uploaded video can be measured: the player reports how far it got
     * and how long the file is. A lesson that is a file or a text has nothing to
     * measure, and an outside video played on somebody else's player reports
     * nothing back, so both keep the button working as they always did. A player
     * that has not reported a length yet is the same case: the rule cannot be
     * checked, and a rule that cannot be checked must not lock a student out.
     */
    private function watchedEnough(Lesson $lesson, LessonProgress $progress): bool
    {
        if ($lesson->kind !== Lesson::KIND_VIDEO) {
            return true;
        }

        $needed = (int) $lesson->course->completion_threshold;

        if ($needed <= 0) {
            return true;
        }

        $watched = $progress->watchedShare();

        if ($watched === null) {
            return true;
        }

        return $watched * 100 >= $needed;
    }

    /**
     * And takes it back, because a student who pressed the button by mistake
     * should not have to ask their trainer to undo it.
     */
    public function incomplete(Request $request, int $lesson)
    {
        $student = $request->user('student');
        $model = Lesson::findOrFail($lesson);

        $this->allow($student, LessonAccess::refusal($student, $model));

        $progress = $this->recordOpen($student, $model);

        if ($progress->isComplete()) {
            $progress->completed_at = null;
            $progress->save();
        }

        return redirect()->route('student.lessons.show', $model->id)
            ->with('status', __('student.lessons.flash.reopened'));
    }

    /**
     * How far into a video the student has got.
     *
     * The player reports it as it plays, so the trainer can see somebody who
     * stopped after four minutes of a forty minute lesson instead of a row that
     * only says "opened". It is the student's own report about their own reading:
     * it is shown as evidence next to the completion they declare, and it never
     * sets that completion.
     */
    public function position(Request $request, int $lesson)
    {
        $student = $request->user('student');
        $model = Lesson::findOrFail($lesson);

        $this->allow($student, LessonAccess::refusal($student, $model));

        // Only a video has a position. Any other kind is a request the page never
        // makes, and saying so is better than recording a number that means
        // nothing.
        abort_unless($model->kind === Lesson::KIND_VIDEO, 422, __('student.lessons.position_video_only'));

        $data = $request->validate([
            'seconds' => ['required', 'integer', 'min:0', 'max:86400'],
            'duration' => ['required', 'integer', 'min:0', 'max:86400'],
        ]);

        $progress = $this->recordOpen($student, $model);

        $furthest = (int) $data['seconds'];

        // A length of zero is a player that has not read the file yet, not a file
        // of no length: it is left alone rather than stored as a fact.
        if ((int) $data['duration'] > 0) {
            $progress->duration_seconds = (int) $data['duration'];
            $furthest = min($furthest, (int) $data['duration']);
        }

        // The deepest point stays the deepest point: a student who goes back to
        // re-watch the first minute has not un-watched the rest of it.
        if ($furthest > (int) $progress->furthest_seconds) {
            $progress->furthest_seconds = $furthest;
        }

        $progress->save();

        return response()->noContent();
    }

    /**
     * Stop here, with the sentence that says why, when the answer is no.
     */
    private function allow(Student $student, ?string $refusal): void
    {
        if ($refusal !== null) {
            abort(LessonAccess::statusFor($refusal), LessonAccess::message($refusal));
        }
    }

    /**
     * This student's row for this lesson, created the first time they touch it.
     *
     * Every action that touches a lesson goes through here, so a student who
     * reports a position before the page has finished loading still ends up with
     * the same single row.
     */
    private function recordOpen(Student $student, Lesson $lesson): LessonProgress
    {
        $progress = LessonProgress::firstOrNew([
            'student_id' => $student->getKey(),
            'lesson_id' => $lesson->id,
        ]);

        if (! $progress->exists) {
            $progress->first_opened_at = now();
        }

        $progress->last_opened_at = now();

        return $progress;
    }
}
