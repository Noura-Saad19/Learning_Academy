<?php

namespace App\Services;

use App\Mail\CourseAnnouncement;
use App\Models\Course;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * One message to everyone whose place on a course is confirmed.
 *
 * Each student gets their own copy, because the frame around the trainer's
 * words (the greeting and the signature) is written in the reader's language.
 * A request that is still waiting, or one that was rejected, holds no place on
 * the roster and is not written to.
 */
class AnnounceToRoster
{
    /**
     * @return array{sent:int, failed:int}
     */
    public function handle(Course $course, string $subject, string $body): array
    {
        $students = Student::whereIn('id', DB::table('course_student')
            ->where('course_id', $course->id)
            ->where('status', 'approve')
            ->pluck('student_id'))
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        return $this->toReaders($students, $course, $subject, $body);
    }

    /**
     * The same message to a set of readers the caller chose: a class, one
     * student, or a trainer. One copy each, in the reader's own language, and a
     * count of who was reached rather than a promise that everybody was.
     *
     * @param  iterable<int, \App\Models\Student|\App\Models\Trainer>  $readers
     * @return array{sent:int, failed:int}
     */
    public function toReaders($readers, ?Course $course, string $subject, string $body): array
    {
        $sent = 0;
        $failed = 0;

        foreach ($readers as $student) {
            try {
                Mail::to($student->email)->send(new CourseAnnouncement($student, $course, $subject, $body));
                $sent++;
            } catch (Throwable $exception) {
                // One address that will not take the message must not stop the
                // rest of the class from getting it. The trainer is told how
                // many were left out instead of being told it all worked.
                report($exception);
                $failed++;
            }
        }

        return ['sent' => $sent, 'failed' => $failed];
    }
}
