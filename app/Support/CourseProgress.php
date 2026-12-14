<?php

namespace App\Support;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Student;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * How far a student has got through a course, and how far everybody on it has.
 *
 * Two pages ask the same question from opposite sides: a student asks "how much
 * of this have I done", and a trainer asks it about the whole class. Both read
 * the answer from here, so the number a student sees and the number their
 * trainer sees cannot drift apart, and the certificate that comes next reads the
 * same `completed_at` these pages do.
 *
 * The denominator is the course's visible lessons. A draft is the trainer's own
 * desk and is not part of what a student was asked to read, so it neither counts
 * towards progress nor holds anybody back.
 */
class CourseProgress
{
    /**
     * The trainer's stalled line, in days, from config so a course with a
     * different rhythm does not need a code change.
     */
    public static function stalledAfterDays(): int
    {
        return max(1, (int) config('lessons.progress.stalled_after_days', 7));
    }

    /**
     * One student's progress through one course.
     *
     * @param  Collection<int, Lesson>|null  $lessons  the course's visible lessons, when the page already has them
     * @param  Collection<int, LessonProgress>|null  $rows  the student's progress rows, when the page already read them
     * @return array{total:int,opened:int,completed:int,percent:int,complete:bool,next:?Lesson}
     */
    public static function summary(Course $course, Student $student, ?Collection $lessons = null, ?Collection $rows = null): array
    {
        $lessons = $lessons ?? $course->visibleLessons()->get();
        $ids = $lessons->pluck('id');

        $rows = $rows ?? ($ids->isEmpty() ? collect() : LessonProgress::query()
            ->where('student_id', $student->getKey())
            ->whereIn('lesson_id', $ids)
            ->get());

        $opened = $rows->filter(fn (LessonProgress $row) => $row->first_opened_at !== null)->count();
        $done = $rows->filter(fn (LessonProgress $row) => $row->isComplete())->pluck('lesson_id')->all();

        // Where to send a student who is coming back to the course: the first
        // lesson they have not finished, in the order the trainer arranged.
        $next = $lessons->first(fn (Lesson $lesson) => ! in_array($lesson->id, $done, true));

        return [
            'total' => $lessons->count(),
            'opened' => $opened,
            'completed' => count($done),
            'percent' => self::percent(count($done), $lessons->count()),
            'complete' => $lessons->isNotEmpty() && count($done) === $lessons->count(),
            'next' => $next,
        ];
    }

    /**
     * The same answer for everybody on the course, in one query rather than one
     * per student: a class of forty is not forty round trips.
     *
     * @param  Collection<int, Student>  $students
     * @param  Collection<int, Lesson>|null  $lessons
     * @return Collection<int, array{student:Student,opened:int,completed:int,total:int,percent:int,complete:bool,last_seen:?Carbon,completed_at:?Carbon,stalled:bool}>
     */
    public static function forStudents(Course $course, Collection $students, ?Collection $lessons = null): Collection
    {
        $lessons = $lessons ?? $course->visibleLessons()->get();
        $ids = $lessons->pluck('id');
        $total = $lessons->count();

        $rows = $students->isEmpty() || $ids->isEmpty() ? collect() : LessonProgress::query()
            ->whereIn('student_id', $students->pluck('id'))
            ->whereIn('lesson_id', $ids)
            ->get()
            ->groupBy('student_id');

        return $students->map(function (Student $student) use ($rows, $total) {
            /** @var Collection<int, LessonProgress> $mine */
            $mine = $rows->get($student->getKey(), collect());

            $opened = $mine->filter(fn (LessonProgress $row) => $row->first_opened_at !== null)->count();
            $done = $mine->filter(fn (LessonProgress $row) => $row->isComplete());
            $complete = $total > 0 && $done->count() === $total;

            // The last sign of life on this course: opening a lesson or finishing
            // one both count, because a student who finished the last lesson and
            // shut the laptop has not stalled.
            $lastSeen = $mine->map(fn (LessonProgress $row) => $row->last_opened_at)
                ->merge($done->map(fn (LessonProgress $row) => $row->completed_at))
                ->filter()->sortDesc()->first();

            return [
                'student' => $student,
                'opened' => $opened,
                'completed' => $done->count(),
                'total' => $total,
                'percent' => self::percent($done->count(), $total),
                'complete' => $complete,
                'last_seen' => $lastSeen,
                'completed_at' => $done->map(fn (LessonProgress $row) => $row->completed_at)->filter()->sortDesc()->first(),
                'stalled' => self::stalled($lastSeen, $complete),
            ];
        })->values();
    }

    /**
     * Every lesson of the course, with how many of the approved students opened
     * it, finished it, and watched its video to the end.
     *
     * One query for the whole table: the counts are grouped by lesson in the
     * database, and the enrolment join is what keeps a student who has left the
     * course out of the numbers.
     *
     * @param  Collection<int, Lesson>  $lessons
     * @return Collection<int, array{lesson:Lesson,opened:int,completed:int,watched:int,total:int}>
     */
    public static function forLessons(Course $course, Collection $lessons, int $studentCount): Collection
    {
        $ids = $lessons->pluck('id');

        $counts = $ids->isEmpty() ? collect() : DB::table('lesson_progress')
            ->join('course_student', function ($join) use ($course) {
                $join->on('course_student.student_id', '=', 'lesson_progress.student_id')
                    ->where('course_student.course_id', '=', $course->id)
                    ->where('course_student.status', '=', 'approve');
            })
            ->whereIn('lesson_progress.lesson_id', $ids)
            ->groupBy('lesson_progress.lesson_id')
            ->selectRaw(
                'lesson_progress.lesson_id as lesson_id,'
                .' count(lesson_progress.id) as opened,'
                .' count(lesson_progress.completed_at) as completed,'
                .' sum(case when lesson_progress.duration_seconds > 0'
                .' and lesson_progress.furthest_seconds >= lesson_progress.duration_seconds * ? then 1 else 0 end) as watched',
                [(float) config('lessons.progress.near_end_share', 0.9)]
            )
            ->get()
            ->keyBy('lesson_id');

        return $lessons->map(function (Lesson $lesson) use ($counts, $studentCount) {
            $row = $counts->get($lesson->id);

            return [
                'lesson' => $lesson,
                'opened' => (int) ($row->opened ?? 0),
                'completed' => (int) ($row->completed ?? 0),
                'watched' => (int) ($row->watched ?? 0),
                'total' => $studentCount,
            ];
        })->values();
    }

    /**
     * One lesson, student by student, for the page a trainer opens when a
     * course's numbers raise a question about one lesson.
     *
     * @param  Collection<int, Student>  $students
     * @return Collection<int, array{student:Student,progress:?LessonProgress,stalled:bool}>
     */
    public static function forOneLesson(Lesson $lesson, Collection $students): Collection
    {
        $rows = $students->isEmpty() ? collect() : LessonProgress::query()
            ->where('lesson_id', $lesson->id)
            ->whereIn('student_id', $students->pluck('id'))
            ->get()
            ->keyBy('student_id');

        return $students->map(function (Student $student) use ($rows) {
            /** @var LessonProgress|null $progress */
            $progress = $rows->get($student->getKey());

            return [
                'student' => $student,
                'progress' => $progress,
                'stalled' => $progress !== null
                    && ! $progress->isComplete()
                    && self::stalled($progress->last_opened_at, false),
            ];
        })->values();
    }

    /**
     * Whether a student has gone quiet: they started, they have not finished,
     * and nothing has happened for the configured number of days.
     *
     * Somebody who never opened anything is not stalled, they are not started,
     * and the page says so instead: the two need different words from a trainer.
     */
    public static function stalled(?Carbon $lastSeen, bool $complete): bool
    {
        if ($complete || $lastSeen === null) {
            return false;
        }

        return $lastSeen->lessThan(now()->subDays(self::stalledAfterDays()));
    }

    /**
     * A share of the course as a whole number, for the width of a bar.
     */
    public static function percent(int $done, int $total): int
    {
        if ($total <= 0) {
            return 0;
        }

        return (int) round($done * 100 / $total);
    }

    /**
     * Seconds as a player writes them: 4:07, or 1:02:03 for a long lesson.
     */
    public static function clock(?int $seconds): ?string
    {
        if ($seconds === null) {
            return null;
        }

        $seconds = max(0, $seconds);
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $rest = $seconds % 60;

        return $hours > 0
            ? sprintf('%d:%02d:%02d', $hours, $minutes, $rest)
            : sprintf('%d:%02d', $minutes, $rest);
    }
}
