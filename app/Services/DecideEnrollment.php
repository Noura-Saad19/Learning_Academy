<?php

namespace App\Services;

use App\Mail\EnrollmentDecision;
use App\Models\Course;
use App\Models\Student;
use App\Models\RejectionReason;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;
use Throwable;

class DecideEnrollment
{
    public const UNCHANGED = 'unchanged';
    public const SENT = 'sent';
    public const DELIVERY_FAILED = 'delivery_failed';

    /**
     * The course has no place left, so the decision was not recorded and
     * nothing was mailed. The request keeps its place in the queue.
     */
    public const FULL = 'full';

    /**
     * A student asked for a place, and the request is waiting for an answer.
     */
    public const REQUESTED = 'requested';

    /**
     * The student already holds a row for this course; `status` says which.
     */
    public const ALREADY = 'already';

    /**
     * The course is off the public site, so it takes no new requests.
     */
    public const CLOSED = 'closed';

    /**
     * A rejection has to say why, and nobody said. Nothing was recorded and
     * nothing was mailed: the request keeps its place in the queue.
     */
    public const NO_REASON = 'no_reason';

    public function handle(int $courseId, int $studentId, string $status, $reasonChoice = null, $writtenReason = null): string
    {
        if (! in_array($status, ['approve', 'reject'], true)) {
            throw new InvalidArgumentException('Unknown enrollment decision.');
        }

        // A rejection carries the reason it was given. An approval carries none,
        // so reversing a rejection clears the reason it had: an approved row is
        // never left holding why it was once refused.
        $details = DB::transaction(function () use ($courseId, $studentId, $status, $reasonChoice, $writtenReason) {
            $course = Course::lockForUpdate()->find($courseId);
            if (! $course) {
                return null;
            }

            $enrollments = DB::table('course_student')->where('course_id', $course->id)->where('student_id', $studentId);
            $enrollment = $enrollments->lockForUpdate()->first();
            if (! $enrollment) {
                return null;
            }

            // Replaying a decision never sends another email.
            if ($enrollment->status === $status) {
                return null;
            }

            // A rejection has to say why. It is checked here, inside the same
            // transaction that would record the decision, so a caller cannot
            // skip the rule and an already-answered request is still reported
            // as answered rather than as missing a reason.
            $reason = $status === 'reject' ? RejectionReason::resolve($reasonChoice, $writtenReason) : null;
            if ($status === 'reject' && $reason === null) {
                return self::NO_REASON;
            }

            // A place is taken when a student enters the roster, so only an
            // approval can go past the capacity, and the course row locked
            // above is what keeps two approvals for the last place apart: the
            // count below and the update after it are one step nobody else can
            // slip into.
            if ($status === 'approve' && ! $course->hasRoomForAnotherStudent()) {
                return self::FULL;
            }

            $student = Student::findOrFail($enrollment->student_id);
            $enrollments->update([
                'status' => $status,
                'rejection_reason' => $reason['text'] ?? null,
                'rejection_reason_id' => $reason['id'] ?? null,
                'rejection_reason_en' => $reason['en'] ?? null,
                'rejection_reason_ar' => $reason['ar'] ?? null,
                'updated_at' => now(),
            ]);

            return [$student, $course, $reason];
        }, 3);

        if ($details === self::FULL || $details === self::NO_REASON) {
            return $details;
        }

        if (! $details) {
            return self::UNCHANGED;
        }

        // Mail runs after the database transaction, never during a lock or retry.
        [$student, $course, $reason] = $details;
        try {
            Mail::to($student->email)
                ->locale($student->locale ?: config('app.locale'))
                ->send(new EnrollmentDecision($student, $course, $status, $reason['text'] ?? null, $reason['en'] ?? null, $reason['ar'] ?? null));
        } catch (Throwable $exception) {
            report($exception);

            return self::DELIVERY_FAILED;
        }

        return self::SENT;
    }

    /**
     * Put a student on a course's roster when there is no request to answer:
     * the admin's "add a course" form. It fills the same place an approval
     * fills, so it takes the same lock and makes the same check, or an admin
     * could quietly take the place a trainer was told was gone.
     */
    public function assign(int $courseId, int $studentId): bool
    {
        return DB::transaction(function () use ($courseId, $studentId) {
            $course = Course::whereKey($courseId)->lockForUpdate()->firstOrFail();

            if (! $course->hasRoomForAnotherStudent()) {
                return false;
            }

            DB::table('course_student')->insert([
                'course_id' => $course->id,
                'student_id' => $studentId,
                'status' => 'approve',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return true;
        }, 3);
    }

    /**
     * A student asking for a place from their own account.
     *
     * It writes the row the admin's queue reads: pending, one per student per
     * course, and it takes the course row lock so the "already there?" check and
     * the insert are one step. Capacity is not checked here, because a request
     * that is still waiting holds no place: the place is taken at the approval,
     * which is where hasRoomForAnotherStudent() belongs.
     *
     * @return array{outcome: string, course: ?Course, status: ?string}
     */
    public function request(int $courseId, int $studentId): array
    {
        return DB::transaction(function () use ($courseId, $studentId) {
            $course = Course::whereKey($courseId)->lockForUpdate()->first();

            if ($course === null || $course->isArchived()) {
                return ['outcome' => self::CLOSED, 'course' => $course, 'status' => null];
            }

            $existing = DB::table('course_student')
                ->where('course_id', $course->id)
                ->where('student_id', $studentId)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                return ['outcome' => self::ALREADY, 'course' => $course, 'status' => $existing->status];
            }

            DB::table('course_student')->insert([
                'course_id' => $course->id,
                'student_id' => $studentId,
                'status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return ['outcome' => self::REQUESTED, 'course' => $course, 'status' => 'pending'];
        }, 3);
    }
}
