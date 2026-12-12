<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\Course;
use App\Models\EnrollmentRemoval;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Support\Facades\DB;

/**
 * Take one student off one course.
 *
 * The course_student row is the record of what the student asked for and what
 * they were told, and deleting it is the only way a place is given back. So the
 * removal is written down first, with who ended it and when, and the row goes
 * in the same transaction: an enrolment that disappeared without its record
 * would leave no trace that the student was ever on the course.
 *
 * Both areas that remove an enrolment go through here, the admin's course list
 * on a student and the trainer's own roster, so the place is freed and the
 * history is kept the same way whichever area asked.
 *
 * The record says who did it in removed_by_type and removed_by_id, which name
 * the admin or the trainer themselves. removed_by_name is the name to print,
 * copied in so the student's page shows it without loading the account.
 */
class RemoveEnrollment
{
    /**
     * @return string|null The status the enrolment had before it went, or null
     *                     when the student was not on the course at all.
     */
    public function handle(Course $course, Student $student, ?Admin $admin = null, ?Trainer $trainer = null): ?string
    {
        // The admin is asked first: a call that names both came from the
        // admin's list, and that list signs the removal with the admin.
        $remover = $admin ?? $trainer;

        return DB::transaction(function () use ($course, $student, $admin, $trainer, $remover) {
            // The row is locked while it is read, so two removals of the same
            // enrolment cannot both write a record for it.
            $enrollment = DB::table('course_student')
                ->where('course_id', $course->id)
                ->where('student_id', $student->id)
                ->lockForUpdate()
                ->first();

            if ($enrollment === null) {
                return null;
            }

            EnrollmentRemoval::create([
                'student_id' => $student->id,
                'student_name' => $student->name,
                'student_email' => $student->email,
                'course_id' => $course->id,
                'course_name' => $course->name,
                'status_at_removal' => $enrollment->status,
                'admin_id' => $admin === null ? null : $admin->id,
                // The name to print, copied in as it is now: the student's
                // page shows it without loading the account, and it stays
                // readable if the account goes. An admin is named by the
                // username they sign in with; a trainer has none, so their
                // name is what the record keeps.
                'removed_by_name' => $admin === null
                    ? ($trainer === null ? null : $trainer->name)
                    : $admin->username,
                // Who ended it, as the person rather than as an admin: the
                // pair points at the admin or at the trainer, so a trainer
                // removal no longer reads as one nobody made.
                'removed_by_type' => $remover === null ? null : get_class($remover),
                'removed_by_id' => $remover === null ? null : $remover->getKey(),
                'removed_at' => now(),
            ]);

            DB::table('course_student')->where('id', $enrollment->id)->delete();

            return $enrollment->status;
        });
    }
}
