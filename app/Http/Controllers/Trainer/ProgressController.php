<?php

namespace App\Http\Controllers\Trainer;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Student;
use App\Support\CourseProgress;
use App\Support\ListFilters;
use App\Support\ListSearch;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * What a class has done with a course: which students opened which lessons, how
 * far they got, who finished, and who has gone quiet.
 *
 * There are no live sessions, so this page is the attendance register. It reads
 * the same rows the student's own page reads (App\Support\CourseProgress), so a
 * student who sees "4 of 7 done" and a trainer who sees "4 of 7" are looking at
 * one fact rather than two that happen to be close.
 *
 * A course that is not this trainer's answers 404 rather than 403, like the
 * roster and the lessons beside it: confirming that a course exists is itself
 * something only its owner should learn.
 */
class ProgressController extends Controller
{
    private const PER_PAGE = 20;

    /** The states the page offers as a filter. Anything else is ignored. */
    private const STATES = ['', 'stalled', 'done'];

    /**
     * One course, student by student, and lesson by lesson.
     */
    public function course(Request $request, int $course)
    {
        $ownCourse = Course::findOrFail($course);
        abort_unless(Gate::allows('view', $ownCourse), 404);

        // The lessons a student on this course was given: a draft is the
        // trainer's own desk and nobody's progress depends on it.
        $lessons = $ownCourse->visibleLessons()->get();
        $students = $this->studentsOf($ownCourse);

        $rows = CourseProgress::forStudents($ownCourse, $students, $lessons);

        $search = ListSearch::term($request);
        $state = ListFilters::value($request, 'state', self::STATES);

        // The roster of one course is bounded by its capacity, so the list is
        // filtered and paged here rather than in SQL: the counts above the list
        // are then the whole class, whatever the trainer has narrowed it to.
        $shown = $rows
            ->when($search !== '', function ($all) use ($search) {
                return $all->filter(fn (array $row) => mb_stripos($row['student']->name, $search) !== false);
            })
            ->when($state === 'stalled', fn ($all) => $all->filter(fn (array $row) => $row['stalled']))
            ->when($state === 'done', fn ($all) => $all->filter(fn (array $row) => $row['complete']))
            ->values();

        $page = (int) LengthAwarePaginator::resolveCurrentPage();
        $paginator = new LengthAwarePaginator(
            $shown->forPage($page, self::PER_PAGE)->values(),
            $shown->count(),
            self::PER_PAGE,
            $page,
            [
                'path' => route('trainer.courses.progress', $ownCourse->id),
                'query' => array_filter(['q' => $search, 'state' => $state]),
            ]
        );

        // A page number past the end is a bookmark that has gone stale, not an
        // error: send the trainer to the last page that still exists, the way
        // the roster does.
        if ($shown->isNotEmpty() && $page > $paginator->lastPage()) {
            $query = array_filter(['q' => $search, 'state' => $state]);
            if ($paginator->lastPage() > 1) {
                $query['page'] = $paginator->lastPage();
            }

            return redirect()->to(route('trainer.courses.progress', ['course' => $ownCourse->id] + $query));
        }

        return view('trainer.progress.course', [
            'course' => $ownCourse,
            'students' => $paginator,
            'lessons' => CourseProgress::forLessons($ownCourse, $lessons, $students->count()),
            'summary' => [
                'students' => $students->count(),
                'lessons' => $lessons->count(),
                'finished' => $rows->where('complete', true)->count(),
                'stalled' => $rows->where('stalled', true)->count(),
                'stalled_after' => CourseProgress::stalledAfterDays(),
            ],
            'search' => $search,
            // What the filter is set to, for the page's own "is anything
            // narrowed" checks, and the same value again in $filters for the
            // select the shared partial draws.
            'state' => $state,
            // The same filter bar the request queue uses: one select, defined
            // here so the page and the query agree on what it may say.
            'filters' => [[
                'name' => 'state',
                'label' => __('trainer.progress.state_label'),
                'all' => __('trainer.progress.state_all'),
                'value' => $state,
                'options' => [
                    'stalled' => __('trainer.progress.state_stalled'),
                    'done' => __('trainer.progress.state_done'),
                ],
            ]],
        ]);
    }

    /**
     * One lesson, student by student: who opened it, who finished it, and how
     * far into the video each of them got.
     */
    public function lesson(Request $request, int $course, int $lesson)
    {
        $ownCourse = Course::findOrFail($course);
        abort_unless(Gate::allows('view', $ownCourse), 404);

        // A lesson that belongs to another course is not one of this course's
        // lessons, and answers 404 for the same reason the course does.
        $model = $ownCourse->lessons()->ordered()->findOrFail($lesson);

        $rows = CourseProgress::forOneLesson($model, $this->studentsOf($ownCourse));

        return view('trainer.progress.lesson', [
            'course' => $ownCourse,
            'lesson' => $model,
            'rows' => $rows,
            'opened' => $rows->filter(fn (array $row) => $row['progress'] !== null)->count(),
            'completed' => $rows->filter(fn (array $row) => $row['progress'] !== null && $row['progress']->isComplete())->count(),
            'stalled_after' => CourseProgress::stalledAfterDays(),
        ]);
    }

    /**
     * Everybody whose place on this course is confirmed.
     *
     * The same list the roster shows, in the same order: a student who has been
     * taken off the course is not somebody whose progress the trainer still
     * reports on, and their reading is not counted in any total here.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, Student>
     */
    private function studentsOf(Course $course)
    {
        return Student::query()
            ->join('course_student', 'course_student.student_id', '=', 'students.id')
            ->where('course_student.course_id', $course->id)
            ->where('course_student.status', 'approve')
            ->select(['students.id', 'students.name', 'students.email'])
            ->orderBy('students.name')->orderBy('students.id')
            ->get();
    }
}
