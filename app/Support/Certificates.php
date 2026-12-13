<?php

namespace App\Support;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\Student;
use Illuminate\Support\Collection;
use RuntimeException;

/**
 * The certificates, and the one rule that makes them mean anything: one exists
 * because a student finished every lesson they were given, and it stops being
 * current the moment that is no longer true.
 *
 * Completion is written in one place (the student marking a lesson finished) and
 * read in one place (App\Support\CourseProgress), so this class asks the same
 * question the student's course page asks instead of keeping its own idea of
 * "finished". A certificate is never granted by hand, by an admin or by a
 * trainer: there is no route that issues one, which is why one cannot be bought
 * or given away.
 */
class Certificates
{
    /**
     * Make the certificates agree with the truth, after completion changed.
     *
     * Called whenever a lesson's `completed_at` moves (see the hook on
     * App\Models\LessonProgress), so it is safe to call more than once: a
     * student pressing the button twice, or a page reloaded, ends in the same
     * state as pressing it once.
     *
     * Three things can happen here:
     *
     * - the course is finished and no certificate covers it: one is issued;
     * - the course is no longer finished: the current certificate is withdrawn,
     *   because a paper that says somebody finished must not outlive the fact;
     * - the course grew and the student has finished the longer course: the old
     *   certificate is superseded by a new one, and both stay on the roll.
     */
    public static function sync(Student $student, Course $course): ?Certificate
    {
        $summary = CourseProgress::summary($course, $student);
        $current = self::current($student, $course);

        if (! $summary['complete']) {
            if ($current !== null) {
                $current->forceFill(['withdrawn_at' => now()])->save();
            }

            return null;
        }

        // Already certified for exactly this course: nothing to do, and nothing
        // to say, so a student who presses the last lesson twice gets one
        // certificate and one code.
        if ($current !== null && (int) $current->lessons_count === (int) $summary['total']) {
            return $current;
        }

        if ($current !== null) {
            $current->forceFill(['superseded_at' => now()])->save();
        }

        // A student who took a lesson back and then finished it again gets the
        // certificate they already had rather than a second code: the link they
        // shared keeps working, and the roll does not fill with near duplicates.
        $withdrawn = Certificate::query()
            ->where('student_id', $student->getKey())
            ->where('course_id', $course->getKey())
            ->where('lessons_count', (int) $summary['total'])
            ->whereNotNull('withdrawn_at')
            ->latest('issued_at')
            ->first();

        if ($withdrawn !== null) {
            $withdrawn->forceFill(['withdrawn_at' => null])->save();

            return $withdrawn;
        }

        return self::issue($student, $course, (int) $summary['total']);
    }

    /**
     * The certificate that currently stands for this student on this course, or
     * null when there is none.
     */
    public static function current(Student $student, Course $course): ?Certificate
    {
        return Certificate::query()
            ->where('student_id', $student->getKey())
            ->where('course_id', $course->getKey())
            ->whereNull('withdrawn_at')
            ->whereNull('superseded_at')
            ->latest('issued_at')
            ->first();
    }

    /**
     * Everything one student has been issued, newest first, with the course each
     * one names so the list does not ask for it row by row.
     *
     * @return Collection<int, Certificate>
     */
    public static function forStudent(Student $student): Collection
    {
        return Certificate::query()
            ->with('course:id,name')
            ->where('student_id', $student->getKey())
            ->orderByDesc('issued_at')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Everything issued for one course, newest first: the trainer's record of
     * what their course has handed out.
     *
     * @return Collection<int, Certificate>
     */
    public static function forCourse(Course $course): Collection
    {
        return Certificate::query()
            ->with('student:id,name,email')
            ->where('course_id', $course->getKey())
            ->orderByDesc('issued_at')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * The certificate a typed code names, or null when nothing does.
     *
     * A code that is not the right length is answered without asking the
     * database: the page is open to anyone, so the cheapest wrong answer is the
     * best one.
     */
    public static function find(?string $code): ?Certificate
    {
        $serial = Certificate::normalise($code);

        if (strlen($serial) !== Certificate::SERIAL_LENGTH) {
            return null;
        }

        return Certificate::query()
            ->with('course:id,name')
            ->where('serial', $serial)
            ->first();
    }

    /**
     * A serial nobody else holds.
     *
     * Twelve letters from a thirty-one letter alphabet is about 59 bits, so a
     * collision is not something that happens; the unique index on the column is
     * there for the day it does, and this loop is what keeps a clash from
     * becoming an error page.
     */
    public static function newSerial(): string
    {
        $alphabet = Certificate::SERIAL_ALPHABET;
        $last = strlen($alphabet) - 1;

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $serial = '';

            for ($letter = 0; $letter < Certificate::SERIAL_LENGTH; $letter++) {
                $serial .= $alphabet[random_int(0, $last)];
            }

            if (! Certificate::query()->where('serial', $serial)->exists()) {
                return $serial;
            }
        }

        throw new RuntimeException('No unused certificate serial could be drawn.');
    }

    /**
     * Write the certificate itself. Only called once the course is known to be
     * finished, and the three facts are copied rather than pointed at, so the
     * paper keeps saying what it said on the day.
     */
    private static function issue(Student $student, Course $course, int $lessons): Certificate
    {
        return Certificate::create([
            'student_id' => $student->getKey(),
            'course_id' => $course->getKey(),
            'serial' => self::newSerial(),
            'student_name' => $student->name,
            'course_name' => $course->name,
            'lessons_count' => $lessons,
            'issued_at' => now(),
        ]);
    }
}
