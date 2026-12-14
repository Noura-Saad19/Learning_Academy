<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\Course;
use App\Models\EnrollmentRemoval;
use App\Models\Student;
use App\Models\Trainer;
use App\Notifications\EnrollmentRemoved;
use App\Services\WaitingList\WaitingList;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Take one student off one course.
 *
 * The course_student row is the record of what the student asked for and what
 * they were told, and deleting it is the only way a place is given back. So the
 * removal is written down first, with who ended it and when, and the row goes
 * in the same transaction: an enrolment that disappeared without its record
 * would leave no trace that the student was ever on the course.
 *
 * Every area that removes an enrolment goes through here - the admin's course
 * list on a student, the trainer's own roster, and the student withdrawing
 * their own request - so the place is freed and the history is kept the same
 * way whichever area asked. The row is locked while it is read, so two removals
 * of the same enrolment cannot both write a record for it, and an approval
 * cannot land on a row that is being taken away in the same moment.
 *
 * The record says who did it in removed_by_type and removed_by_id, which name
 * the admin, the trainer or the student themselves. removed_by_name is the name
 * to print, copied in so the student's page shows it without loading the
 * account.
 */
class RemoveEnrollment
{
    /**
     * The student withdrew their own request, and it is gone.
     */
    public const REMOVED = 'removed';

    /**
     * There was no row for this student on this course.
     */
    public const MISSING = 'missing';

    /**
     * The request was already answered, so it is the academy's to change.
     */
    public const ANSWERED = 'answered';

    /**
     * The student paid for this place and the money has not been given back, so
     * the removal is held until it is.
     */
    public const PAID_UNREFUNDED = 'paid_unrefunded';

    /**
     * Take a student off a course on somebody else's decision.
     *
     * @param  Admin|Trainer|null  $removedBy
     * @return string|null The status the enrolment had before it went, or null
     *                     when the student was not on the course at all.
     */
    public function handle(Course $course, Student $student, $removedBy = null): ?string
    {
        $status = DB::transaction(function () use ($course, $student, $removedBy) {
            $enrollment = $this->lock($course, $student);

            if ($enrollment === null) {
                return null;
            }

            // Money that was taken and not given back holds the removal: the
            // academy does not keep the fee for a place it is taking away.
            if ($this->paidAndNotRefunded((int) $enrollment->id)) {
                return self::PAID_UNREFUNDED;
            }

            $this->record($enrollment, $course, $student, $removedBy);

            return $enrollment->status;
        });

        if ($status === null || $status === self::PAID_UNREFUNDED) {
            return $status;
        }

        // The removal is committed before anybody is told about it. A student
        // whose place is gone hears it from the bell and by mail; the trainer
        // hears it too, unless they are the one who did it.
        $this->tell($course, $student, $removedBy);

        // The place this row was holding is free now. It goes to the front of
        // the course's waiting list before the public ever sees it free, which
        // is the promise the queue makes. A course with no queue, or with no
        // free place, is left alone.
        app(WaitingList::class)->offerNextPlaces($course);

        return $status;
    }

    /**
     * Tell the student, and the course's trainer, that the enrolment ended.
     *
     * A trainer who removed the student themselves is left out: a notice for
     * your own action is noise. A failure to reach one reader is reported and
     * does not undo the removal or silence the other reader.
     *
     * @param  Admin|Trainer|null  $removedBy
     */
    private function tell(Course $course, Student $student, $removedBy): void
    {
        $recipients = [$student];

        $trainer = $course->trainer;
        if ($trainer !== null && ! ($removedBy instanceof Trainer && $removedBy->getKey() === $trainer->getKey())) {
            $recipients[] = $trainer;
        }

        foreach ($recipients as $recipient) {
            try {
                $recipient->notify(
                    (new EnrollmentRemoved($student, $course, $this->nameOf($removedBy)))
                        ->locale($recipient->locale ?: config('app.locale'))
                );
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }

    /**
     * The student withdrawing a request they made themselves.
     *
     * Only a request that is still waiting for an answer can go: once the
     * academy has decided, the student has to ask them to change it. The status
     * is read under the same lock that deletes the row, so an approval landing
     * at that moment is either seen here and refused, or it happens after the
     * row has gone and finds nothing to approve.
     *
     * @return string One of REMOVED, MISSING or ANSWERED.
     */
    public function cancelByStudent(Course $course, Student $student): string
    {
        $outcome = DB::transaction(function () use ($course, $student) {
            $enrollment = $this->lock($course, $student);

            if ($enrollment === null) {
                return self::MISSING;
            }

            if ($enrollment->status !== 'pending') {
                return self::ANSWERED;
            }

            // The student is the one who ended it, so the record names them.
            $this->record($enrollment, $course, $student, $student);

            return self::REMOVED;
        });

        // A withdrawn request may have been holding a place until it was paid
        // for. If it was, that place is offered to the waiting list now.
        if ($outcome === self::REMOVED) {
            app(WaitingList::class)->offerNextPlaces($course);
        }

        return $outcome;
    }

    /**
     * The row for this pair, held for the rest of the transaction.
     *
     * @return object|null
     */
    private function lock(Course $course, Student $student)
    {
        return DB::table('course_student')
            ->where('course_id', $course->id)
            ->where('student_id', $student->id)
            ->lockForUpdate()
            ->first();
    }

    /**
     * Write the removal down, then take the row away. Both, or neither.
     *
     * @param  object  $enrollment
     * @param  Admin|Trainer|Student|null  $removedBy
     */
    private function record($enrollment, Course $course, Student $student, $removedBy): void
    {
        EnrollmentRemoval::create([
            'student_id' => $student->id,
            'student_name' => $student->name,
            'student_email' => $student->email,
            'course_id' => $course->id,
            'course_name' => $course->name,
            'status_at_removal' => $enrollment->status,
            'admin_id' => $removedBy instanceof Admin ? $removedBy->getKey() : null,
            // The name to print, copied in as it is now: the student's page
            // shows it without loading the account, and it stays readable if the
            // account goes. An admin is named by the username they sign in with;
            // a trainer and a student have none, so their name is what it keeps.
            'removed_by_name' => $this->nameOf($removedBy),
            // Who ended it, as the person rather than as an admin: the pair
            // points at the admin, the trainer, or the student withdrawing.
            'removed_by_type' => $removedBy === null ? null : get_class($removedBy),
            'removed_by_id' => $removedBy === null ? null : $removedBy->getKey(),
            'removed_at' => now(),
        ]);

        DB::table('course_student')->where('id', $enrollment->id)->delete();
    }

    /**
     * @param  Admin|Trainer|Student|null  $removedBy
     */
    private function nameOf($removedBy): ?string
    {
        if ($removedBy instanceof Admin) {
            return $removedBy->username;
        }

        if ($removedBy instanceof Trainer || $removedBy instanceof Student) {
            return $removedBy->name;
        }

        return null;
    }

    /**
     * Whether the money for this request was taken and not given back.
     */
    private function paidAndNotRefunded(int $enrollmentId): bool
    {
        return \App\Models\Payment::query()
            ->where('course_student_id', $enrollmentId)
            ->where('status', \App\Models\Payment::PAID)
            ->exists();
    }
}
