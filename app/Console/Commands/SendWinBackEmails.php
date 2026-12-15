<?php

namespace App\Console\Commands;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\Student;
use App\Models\WinbackEmail;
use App\Notifications\CourseWentQuiet;
use App\Support\Academy;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * The nudge to a student who stopped opening their lessons.
 *
 * It is one email per student per course, ever: the record row and the unique
 * index on it are what make the command safe to run every morning. A student who
 * finished the course is not nudged, one who withdrew or was removed is not
 * nudged, and the threshold is the academy's own, in settings, where 0 turns the
 * whole thing off.
 */
class SendWinBackEmails extends Command
{
    protected $signature = 'students:win-back';

    protected $description = 'Write to students who have not opened a lesson on a course for a while';

    public function handle(): int
    {
        $days = (int) Academy::settings()->winback_days;

        if ($days <= 0) {
            $this->info('The nudge is switched off.');

            return self::SUCCESS;
        }

        $cutoff = now()->subDays($days);
        $sent = 0;

        // Every approved place. A place that was refused, withdrawn or removed
        // has no row with this status, so those students are never nudged.
        $enrolments = DB::table('course_student')
            ->where('status', 'approve')
            ->get(['student_id', 'course_id']);

        foreach ($enrolments as $enrolment) {
            $student = Student::find($enrolment->student_id);
            $course = Course::find($enrolment->course_id);

            if ($student === null || $course === null) {
                continue;
            }

            // Finished: the certificate is the proof, and a finished student is
            // not somebody who stopped.
            if (Certificate::where('student_id', $student->id)
                ->where('course_id', $course->id)
                ->whereNull('withdrawn_at')
                ->exists()) {
                continue;
            }

            // The last time they opened any lesson of this course.
            $lastSeen = DB::table('lesson_progress')
                ->join('lessons', 'lessons.id', '=', 'lesson_progress.lesson_id')
                ->where('lessons.course_id', $course->id)
                ->where('lesson_progress.student_id', $student->id)
                ->max('lesson_progress.last_opened_at');

            if ($lastSeen === null || $lastSeen >= $cutoff) {
                continue;
            }

            // Already nudged about this course: never twice.
            if (WinbackEmail::where('student_id', $student->id)->where('course_id', $course->id)->exists()) {
                continue;
            }

            $student->notify(
                (new CourseWentQuiet($student, $course))->locale($student->locale ?: config('app.locale'))
            );

            WinbackEmail::create([
                'student_id' => $student->id,
                'course_id' => $course->id,
                'last_seen_at' => $lastSeen,
                'sent_at' => now(),
            ]);

            $sent++;
        }

        $this->info('Nudged '.$sent.' student(s).');

        return self::SUCCESS;
    }
}
