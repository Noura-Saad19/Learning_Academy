<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Student;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * A visitor asking for a place on a course, from the public enrolment form.
 *
 * The student row and the course_student row are one write. They used to be
 * two: the student was saved, and the request was inserted after it with the
 * query builder. A request that saved the student and then failed left a person
 * with no request behind, and the visitor was shown an error page for something
 * that half happened.
 *
 * So both go in one transaction, with the course row locked. The "have they
 * asked already?" check and the insert that follows it are then one step, and
 * two requests for the same place cannot both pass the check and both insert.
 * The unique index on (student_id, course_id) is the last word on it: a request
 * that loses to the index is answered the same way as one that loses the check,
 * instead of coming back as an error page.
 *
 * What happened comes back as one of the OUTCOME values, so the controller
 * answers with a sentence rather than an exception.
 */
class RequestEnrollment
{
    /**
     * The request was written.
     */
    public const REQUESTED = 'requested';

    /**
     * The address already has a row for this course; `status` says which.
     */
    public const ALREADY = 'already';

    /**
     * The course is off the public site, or is no longer there.
     */
    public const COURSE_CLOSED = 'course_closed';

    /**
     * The address belongs to a student account the academy has closed.
     */
    public const STUDENT_CLOSED = 'student_closed';

    /**
     * @return array{outcome: string, course: ?Course, student: ?Student, status: ?string}
     */
    public function handle(int $courseId, string $name, string $email, ?string $speciality): array
    {
        try {
            return $this->write($courseId, $name, $email, $speciality);
        } catch (QueryException $exception) {
            // The index refused a second row for this pair. That is the race the
            // check above is meant to catch, so the visitor is told what a
            // repeat is told, not shown a 500.
            if ($this->isDuplicateRequest($exception)) {
                return $this->readBack($courseId, $email);
            }

            // The unique index on students.email refused a second row for the
            // address: two visitors with one address arrived together and the
            // other one wrote the student first. The row is there now, so the
            // write is asked for once more and finds it - either as the request
            // it just wrote, or as one that was already there.
            if ($this->isDuplicateStudent($exception)) {
                return $this->write($courseId, $name, $email, $speciality);
            }

            throw $exception;
        }
    }

    /**
     * @return array{outcome: string, course: ?Course, student: ?Student, status: ?string}
     */
    private function write(int $courseId, string $name, string $email, ?string $speciality): array
    {
        return DB::transaction(function () use ($courseId, $name, $email, $speciality) {
            $course = Course::whereKey($courseId)->lockForUpdate()->first();

            if ($course === null || $course->isArchived()) {
                return $this->outcome(self::COURSE_CLOSED, $course);
            }

            $student = Student::where('email', $email)->lockForUpdate()->first();

            if ($student !== null && $student->isArchived()) {
                return $this->outcome(self::STUDENT_CLOSED, $course, $student);
            }

            $status = $student === null ? null : $this->statusOf($course, $student);

            if ($status !== null) {
                return $this->outcome(self::ALREADY, $course, $student, $status);
            }

            if ($student === null) {
                $student = Student::create([
                    'name' => $name,
                    'email' => $email,
                    'speciality' => $speciality,
                ]);
            }

            DB::table('course_student')->insert([
                'course_id' => $course->id,
                'student_id' => $student->id,
                'status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $this->outcome(self::REQUESTED, $course, $student, 'pending');
        }, 3);
    }

    /**
     * The state the row for this pair is in now, after a write that lost to it.
     *
     * @return array{outcome: string, course: ?Course, student: ?Student, status: ?string}
     */
    private function readBack(int $courseId, string $email): array
    {
        $course = Course::find($courseId);
        $student = Student::where('email', $email)->first();
        $status = ($course === null || $student === null) ? null : $this->statusOf($course, $student);

        return $this->outcome(self::ALREADY, $course, $student, $status);
    }

    private function statusOf(Course $course, Student $student): ?string
    {
        return DB::table('course_student')
            ->where('course_id', $course->id)
            ->where('student_id', $student->id)
            ->value('status');
    }

    /**
     * Whether the database refused this write because the pair is already
     * there, rather than for a reason of its own.
     */
    private function isDuplicateRequest(QueryException $exception): bool
    {
        return (string) $exception->getCode() === '23000'
            && strpos((string) $exception->getMessage(), 'course_student') !== false;
    }

    /**
     * Whether the database refused this write because the address already has a
     * row, which the unique index on students.email now holds to one.
     */
    private function isDuplicateStudent(QueryException $exception): bool
    {
        return (string) $exception->getCode() === '23000'
            && strpos((string) $exception->getMessage(), 'students.email') !== false;
    }

    /**
     * @return array{outcome: string, course: ?Course, student: ?Student, status: ?string}
     */
    private function outcome(string $outcome, ?Course $course, ?Student $student = null, ?string $status = null): array
    {
        return [
            'outcome' => $outcome,
            'course' => $course,
            'student' => $student,
            'status' => $status,
        ];
    }
}
