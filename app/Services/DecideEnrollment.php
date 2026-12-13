<?php

namespace App\Services;

use App\Mail\EnrollmentSubmitted;
use App\Models\Admin;
use App\Models\Course;
use App\Models\Student;
use App\Models\Trainer;
use App\Notifications\EnrollmentDecided;
use App\Notifications\EnrollmentRequested;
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

    public function handle(int $courseId, int $studentId, string $status, ?Trainer $trainer = null): string
    {
        if (! in_array($status, ['approve', 'reject'], true)) {
            throw new InvalidArgumentException('Unknown enrollment decision.');
        }

        $details = DB::transaction(function () use ($courseId, $studentId, $status, $trainer) {
            // Hold course ownership steady through the decision, even if an
            // administrator is assigning the course to another trainer.
            $courses = $trainer ? $trainer->courses() : Course::query();
            $course = $courses->lockForUpdate()->find($courseId);
            if (! $course) {
                abort_if($trainer !== null, 404);

                return null;
            }

            $enrollments = DB::table('course_student')->where('course_id', $course->id)->where('student_id', $studentId);
            $enrollment = $enrollments->lockForUpdate()->first();
            if (! $enrollment) {
                abort_if($trainer !== null, 404);

                return null;
            }

            // Trainers can answer pending requests only. Admins keep their
            // existing ability to reverse a decision. Replays never mail twice.
            if ($enrollment->status === $status || ($trainer && $enrollment->status !== 'pending')) {
                return null;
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
            $enrollments->update(['status' => $status, 'updated_at' => now()]);

            return [$student, $course];
        }, 3);

        if ($details === self::FULL) {
            return self::FULL;
        }

        if (! $details) {
            return self::UNCHANGED;
        }

        // The notice is dispatched after the database transaction, never during
        // a lock or a retry, so the row it writes describes a decision that is
        // already committed.
        [$student, $course] = $details;
        try {
            $student->notify(
                (new EnrollmentDecided($student, $course, $status))
                    ->locale($student->locale ?: config('app.locale'))
            );
        } catch (Throwable $exception) {
            // Only reachable when the queue runs inside the request (the sync
            // connection). The decision stands, the row is already written, and
            // the caller is told the mail did not go out.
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
        $result = DB::transaction(function () use ($courseId, $studentId) {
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

        // A saved request is the event. What the student and the academy are
        // told about it is dispatched here, after the row is committed, so the
        // notice cannot describe a request that was rolled back.
        if ($result['outcome'] === self::REQUESTED) {
            $result['copy_sent'] = $this->announce($result['course'], $studentId);
        }

        return $result;
    }

    /**
     * Tell the three people a new request concerns: the student (a copy of
     * what they asked for), the trainer who teaches the course, and every
     * admin. The trainer and the admins get the same event through the same
     * notification class; each reader's own language and own landing page come
     * from that reader.
     *
     * This used to live in the student controller. It moved here because a
     * request is a domain event: the admin's queue, the trainer's roster and
     * this path all write the same row through this class, so all three have to
     * announce it the same way.
     */
    private function announce(Course $course, int $studentId): bool
    {
        $student = Student::find($studentId);
        $copySent = false;

        // The student's copy goes out now, not through the queue: the page that
        // follows this request tells them whether it left, and a queued message
        // cannot be asked. A mail server that is down is reported here and does
        // not touch the request, which is already saved.
        if ($student !== null) {
            try {
                Mail::to($student->email)
                    ->locale($student->locale ?: config('app.locale'))
                    ->send(new EnrollmentSubmitted($student, $course));
                $copySent = true;
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        // The course's own trainer, never a trainer at large: a trainer who does
        // not teach this course has nothing to answer and is not told.
        $recipients = array_filter([$course->trainer]);

        foreach (Admin::query()->get(['id', 'email', 'locale']) as $admin) {
            $recipients[] = $admin;
        }

        foreach ($recipients as $recipient) {
            try {
                $recipient->notify(
                    (new EnrollmentRequested($student, $course))
                        ->locale($recipient->locale ?: config('app.locale'))
                );
            } catch (Throwable $exception) {
                // One reader that cannot be reached must not cost the others
                // their notice, and must not fail the saved request.
                report($exception);
            }
        }

        return $copySent;
    }
}
