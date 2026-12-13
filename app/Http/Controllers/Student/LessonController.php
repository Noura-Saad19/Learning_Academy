<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonOpen;
use App\Models\Student;
use App\Support\LessonAccess;
use Illuminate\Http\Request;

/**
 * The student's side of a course: the lessons in order, and one lesson at a time.
 *
 * Both pages are behind the same question, and it is asked in one place
 * (App\Support\LessonAccess): is this student's enrolment in this course
 * approved? A request still waiting, a rejection and a student who never asked
 * are three different answers to a student and the same answer to the site,
 * which is that there is nothing here for them yet.
 *
 * The refusal is a 403 rather than a 404, unlike a trainer who names somebody
 * else's course. The student is not being kept from learning that the course
 * exists, because the course page is public and its lessons are listed on it by
 * title; they are being told that the door is not open yet, and the page says
 * which state their request is in.
 */
class LessonController extends Controller
{
    /**
     * One course, with the lessons this student may open, in the trainer's
     * order, and a mark on the ones they have not opened yet.
     */
    public function course(Request $request, int $course)
    {
        $student = $request->user('student');
        $ownCourse = Course::with('Trainer:id,name')->findOrFail($course);

        $this->allow($student, LessonAccess::refusalForCourse($student, $ownCourse->id));

        $lessons = $ownCourse->visibleLessons()->get();

        // One query for the whole list rather than one per lesson: a course with
        // forty lessons is forty questions the page does not need to ask.
        $opens = LessonOpen::query()
            ->where('student_id', $student->getKey())
            ->whereIn('lesson_id', $lessons->pluck('id'))
            ->get()
            ->keyBy('lesson_id');

        return view('student.lessons.course', [
            'course' => $ownCourse,
            'lessons' => $lessons,
            'opens' => $opens,
            'unopenedCount' => $lessons->reject(fn ($lesson) => $opens->has($lesson->id))->count(),
        ]);
    }

    /**
     * One lesson, and the record that this student has opened it.
     *
     * The record is written on this page load rather than by a button, because
     * reading is what the student came to do and a "mark as read" button would
     * be a second action for the same fact. It writes one row per student per
     * lesson and touches it after that, so the page can say what is still
     * unopened without the table growing with every visit.
     */
    public function show(Request $request, int $lesson)
    {
        $student = $request->user('student');
        $model = Lesson::with('course:id,name,trainer_id', 'course.Trainer:id,name')->findOrFail($lesson);

        $this->allow($student, LessonAccess::refusal($student, $model));

        $this->recordOpen($student, $model);

        // The lessons either side of this one, so a student can read a course in
        // order without going back to the list between every lesson.
        $siblings = $model->course->visibleLessons()->get(['id', 'title', 'position']);
        $index = $siblings->search(fn ($sibling) => $sibling->id === $model->id);

        return view('student.lessons.show', [
            'lesson' => $model,
            'course' => $model->course,
            'previous' => $index === false ? null : $siblings->get($index - 1),
            'next' => $index === false ? null : $siblings->get($index + 1),
            'openedAt' => LessonOpen::query()
                ->where('student_id', $student->getKey())
                ->where('lesson_id', $model->id)
                ->value('first_opened_at'),
        ]);
    }

    /**
     * Stop here, with the sentence that says why, when the answer is no.
     */
    private function allow(Student $student, ?string $refusal): void
    {
        if ($refusal !== null) {
            abort(403, LessonAccess::message($refusal));
        }
    }

    private function recordOpen(Student $student, Lesson $lesson): void
    {
        $open = LessonOpen::firstOrNew([
            'student_id' => $student->getKey(),
            'lesson_id' => $lesson->id,
        ]);

        $open->first_opened_at = $open->first_opened_at ?? now();
        $open->last_opened_at = now();

        $open->save();
    }
}
