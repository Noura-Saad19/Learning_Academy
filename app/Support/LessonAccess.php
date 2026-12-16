<?php

namespace App\Support;

use App\Models\Lesson;
use App\Models\Payment;
use App\Models\Student;
use Illuminate\Support\Facades\DB;

/**
 * Whether a student may open a lesson, and why not when they may not.
 *
 * The rule is one sentence: a lesson is open to a student whose enrolment in its
 * course is approved, or who has already paid for it while the academy has not
 * answered yet. A request still waiting with no payment behind it is not an
 * approval, a rejection is not one, and a student who never asked has no row at
 * all. A draft lesson is the trainer's own copy and is not open to anyone on the
 * course, approved or not.
 *
 * The paid half of that rule is the student's own decision: a student who has
 * paid has bought the place, and the academy's answer is about the paperwork
 * rather than the money, so their lessons open at the moment the payment
 * succeeds instead of at the moment somebody reads the request. The payment is
 * read from the enrolment's own row (payments.course_student_id), falling back to
 * the student and course pair for the rows written before a payment knew which
 * enrolment it paid for. A refunded or failed payment is not a payment, so it
 * does not open anything.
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
        $row = self::enrolment($student, $courseId);

        if ($row === null) {
            return self::NOT_ENROLLED;
        }

        if ($row->status === 'approve') {
            return null;
        }

        if ($row->status === 'reject') {
            // A rejection stands even when the money came in: the academy said
            // no to this student on this course, and a payment does not answer
            // that question.
            return self::REJECTED;
        }

        if ($row->status === 'pending') {
            return self::hasPaid($student, $courseId, (int) $row->id) ? null : self::PENDING;
        }

        return self::NOT_ENROLLED;
    }

    /**
     * Whether the lessons are open only because the money arrived: the request
     * is still with the academy, and the page says so rather than letting a
     * student believe they are enrolled.
     */
    public static function awaitingApproval(Student $student, int $courseId): bool
    {
        $row = self::enrolment($student, $courseId);

        return $row !== null
            && $row->status === 'pending'
            && self::hasPaid($student, $courseId, (int) $row->id);
    }

    /**
     * This student's row on the course, or null when they never asked.
     */
    private static function enrolment(Student $student, int $courseId): ?object
    {
        return DB::table('course_student')
            ->where('student_id', $student->getKey())
            ->where('course_id', $courseId)
            ->first(['id', 'status']);
    }

    /**
     * Whether this enrolment has been paid for. One query: the enrolment's own
     * payments, plus the older rows that name the student and the course without
     * naming the enrolment. A refunded or failed payment is not a payment.
     */
    private static function hasPaid(Student $student, int $courseId, int $enrolmentId): bool
    {
        return DB::table('payments')
            ->where('student_id', $student->getKey())
            ->where('course_id', $courseId)
            ->where('status', Payment::PAID)
            ->where(function ($query) use ($enrolmentId) {
                $query->where('course_student_id', $enrolmentId)
                    ->orWhereNull('course_student_id');
            })
            ->exists();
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

    /**
     * The answer a refusal is given with.
     *
     * A student who never asked about this course gets a 404, the same answer a
     * trainer gets for somebody else's course: there is nothing of theirs here,
     * and confirming that the row exists is not something the site owes them.
     * The other three states are 403 with the sentence that says which one it
     * is - waiting for the academy, refused, or not published yet - because in
     * those the student has a relationship with the course and that page is the
     * only place they are told what happened to their request.
     */
    public static function statusFor(?string $refusal): int
    {
        return $refusal === self::NOT_ENROLLED ? 404 : 403;
    }
}
