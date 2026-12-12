<?php

namespace App\Services;

use App\Mail\EnrollmentDecision;
use App\Models\Course;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;
use Throwable;

class DecideEnrollment
{
    public const UNCHANGED = 'unchanged';
    public const SENT = 'sent';
    public const DELIVERY_FAILED = 'delivery_failed';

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

            $student = Student::findOrFail($enrollment->student_id);
            $enrollments->update(['status' => $status, 'updated_at' => now()]);

            return [$student, $course];
        }, 3);

        if (! $details) {
            return self::UNCHANGED;
        }

        // Mail runs after the database transaction, never during a lock or retry.
        [$student, $course] = $details;
        try {
            Mail::to($student->email)
                ->locale($student->locale ?: config('app.locale'))
                ->send(new EnrollmentDecision($student, $course, $status));
        } catch (Throwable $exception) {
            report($exception);

            return self::DELIVERY_FAILED;
        }

        return self::SENT;
    }
}
