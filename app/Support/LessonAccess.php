<?php

namespace App\Support;

use App\Models\Lesson;
use App\Models\Student;
use Illuminate\Support\Facades\DB;

/**
 * Whether a student may open a lesson, and why not when they may not.
 *
 * The rule is one sentence: a lesson is open to a student whose enrolment in its
 * course is approved, and to nobody else. A request still waiting is not an
 * approval, a rejection is not one, and a student who never asked has no row at
 * all. A draft lesson is the trainer's own copy and is not open to anyone on the
 * course, approved or not.
 *
 * The question is asked here rather than through a policy because a policy
 * answers for the request's own user, and the student area signs its students in
 * on their own guard. One class means the lesson page and the route that streams
 * the file cannot disagree, which is the whole point: a page that hides a link
 * and a route that hands over the bytes have to be the same answer.
 */
class LessonAccess
{
    public const NOT_ENROLLED = 'not_enrolled';
    public const PENDING = 'pending';
    public const REJECTED = 'rejected';
    public const DRAFT = 'draft';

    /**
     * Why this student may not open this lesson, or null when they may.
     */
    public static function refusal(Student $student, Lesson $lesson): ?string
    {
        if ($lesson->isDraft()) {
            return self::DRAFT;
        }

        return self::refusalForCourse($student, (int) $lesson->course_id);
    }

    /**
     * The same question about a course: the page that lists a course's lessons
     * is behind the same door as the lessons themselves, so it asks the same
     * thing rather than counting them for a student who could not open one.
     */
    public static function refusalForCourse(Student $student, int $courseId): ?string
    {
        $status = DB::table('course_student')
            ->where('student_id', $student->getKey())
            ->where('course_id', $courseId)
            ->value('status');

        if ($status === 'approve') {
            return null;
        }

        if ($status === 'pending') {
            return self::PENDING;
        }

        if ($status === 'reject') {
            return self::REJECTED;
        }

        return self::NOT_ENROLLED;
    }

    public static function allows(Student $student, Lesson $lesson): bool
    {
        return self::refusal($student, $lesson) === null;
    }

    /**
     * The sentence a student is given instead of the lesson. Each state has its
     * own, so a student whose request is still waiting is told that rather than
     * that they are not on the course.
     */
    public static function message(string $refusal): string
    {
        return __('student.lessons.refused.'.$refusal);
    }
}
