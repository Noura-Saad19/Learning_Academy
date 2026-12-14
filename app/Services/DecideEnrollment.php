<?php

namespace App\Services;

use App\Mail\EnrollmentSubmitted;
use App\Models\Admin;
use App\Models\Course;
use App\Models\Payment;
use App\Models\PaymentLinkEvent;
use App\Models\Student;
use App\Models\Trainer;
use App\Services\Payments\RecordPayment;
use App\Models\RejectionReason;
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

    /** Every link the site allows for this course has been used up. */
    public const CAPPED = 'capped';

    /**
     * The student is already in this course's waiting list, so they are in line
     * for the place it promises. Asking for the place as well would be a second
     * line for the same thing.
     */
    public const WAITING = 'waiting';

    /**
     * A rejection has to say why, and nobody said. Nothing was recorded and
     * nothing was mailed: the request keeps its place in the queue.
     */
    public const NO_REASON = 'no_reason';

    /**
     * The student paid for this place and the money has not been given back.
     * The decision is held until it is: the academy does not keep money for a
     * place it has taken away.
     */
    public const PAID_UNREFUNDED = 'paid_unrefunded';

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

            // Money that was taken and not given back holds the decision. It is
            // checked under the same lock as the decision itself, so a refund
            // recorded a moment ago is seen, and a rejection cannot slip past a
            // payment that is still the academy's.
            if ($status === 'reject' && $this->paidAndNotRefunded((int) $enrollment->id)) {
                return self::PAID_UNREFUNDED;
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
            if ($status === 'approve' && ! $course->hasRoomForAnotherStudent((int) $enrollment->id)) {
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

            return [$student, $course, $reason, $enrollment->status];
        }, 3);

        if ($details === self::FULL || $details === self::NO_REASON || $details === self::PAID_UNREFUNDED) {
            return $details;
        }

        if (! $details) {
            return self::UNCHANGED;
        }

        [$student, $course, $reason, $previous] = $details;

        // The decision moves the enrolment row, which is a pivot row rather
        // than a model, so no observer sees it: the line is written here, where
        // the decision is made. It is written for the admin who made it and for
        // nobody else, so a request that came from the student's own page is
        // not in the dashboard's log.
        app(AuditLog::class)->record(
            $status === 'approve' ? 'enrollment_approved' : 'enrollment_rejected',
            'student',
            $student->getKey(),
            $student->name,
            [
                'course' => ['old' => null, 'new' => $course->name],
                'status' => ['old' => $previous, 'new' => $status],
            ]
        );

        // What the student reads: the snapshot taken when the decision was made,
        // in the reader's language, never a live lookup of a reason that may
        // since have been edited or deleted.
        $reasonLabel = \App\Models\RejectionReason::labelFor(
            $reason['en'] ?? null,
            $reason['ar'] ?? null,
            $reason['text'] ?? null
        );

        try {
            $student->notify(
                (new EnrollmentDecided($student, $course, $status, $reasonLabel))
                    ->locale($student->locale ?: config('app.locale'))
            );
        } catch (Throwable $exception) {
            // Only reachable when the queue runs inside the request (the sync
            // connection). The decision stands, the row is already written, and
            // the caller is told the mail did not go out.
            report($exception);

            return self::DELIVERY_FAILED;
        }

        // A rejected request that was holding a place gives it back, so the
        // place goes to the front of the course's waiting list. A request that
        // was holding nothing leaves no free place behind and nothing happens.
        if ($status === 'reject') {
            app(\App\Services\WaitingList\WaitingList::class)->offerNextPlaces($course);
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

            // Written in the same transaction as the row it describes: an
            // enrolment that was never committed must not leave a line saying
            // it was.
            $student = Student::find($studentId);

            app(AuditLog::class)->record(
                'enrollment_assigned',
                'student',
                $studentId,
                $student === null ? null : $student->name,
                [
                    'course' => ['old' => null, 'new' => $course->name],
                    'status' => ['old' => null, 'new' => 'approve'],
                ]
            );

            return true;
        }, 3);
    }

    /**
     * A student asking for a place from their own account.
     *
     * It writes the row the admin's queue reads: pending, one per student per
     * course, and it takes the course row lock so the "already there?" check and
     * the insert are one step. The payment row is written in the same
     * transaction, because the fee is due from the moment the place is asked
     * for: the academy's answer is about capacity and eligibility, not money.
     *
     * A request holds a place for the payment window, so the room is counted
     * here as well as at the approval. When the course has no free place the
     * request is still taken - it waits in the queue, as it always did - but it
     * holds nothing, and its payment carries no hold.
     *
     * @return array{outcome: string, course: ?Course, status: ?string, payment: ?Payment}
     */
    public function request(int $courseId, int $studentId, ?RecordPayment $payments = null, ?int $ownQueueEntryId = null): array
    {
        $payments = $payments ?: app(RecordPayment::class);

        $result = DB::transaction(function () use ($courseId, $studentId, $payments, $ownQueueEntryId) {
            $course = Course::whereKey($courseId)->lockForUpdate()->first();

            if ($course === null || $course->isArchived() || $course->isPending()) {
                return ['outcome' => self::CLOSED, 'course' => $course, 'status' => null, 'payment' => null];
            }

            $existing = DB::table('course_student')
                ->where('course_id', $course->id)
                ->where('student_id', $studentId)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                // A request closed because its link ran out is one the student
                // can take up again. The row comes back rather than a second
                // one being written, so the date they first asked stays on
                // record, and the audit trail keeps pointing at the same row.
                if ($existing->expired_at !== null) {
                    return $this->revive($course, $studentId, $existing, $payments);
                }

                return ['outcome' => self::ALREADY, 'course' => $course, 'status' => $existing->status, 'payment' => null];
            }

            $inQueue = DB::table('course_waiting_list')
                ->where('course_id', $course->id)
                ->where('student_id', $studentId)
                ->whereIn('status', ['waiting', 'offered'])
                // The caller's own offer is not a queue to be sent back to: a
                // student taking the place held for them is the request being
                // written here, and their offer is what holds it.
                ->when($ownQueueEntryId !== null, fn ($query) => $query->where('id', '!=', $ownQueueEntryId))
                ->exists();

            if ($inQueue) {
                return ['outcome' => self::WAITING, 'course' => $course, 'status' => null, 'payment' => null];
            }

            // The offer being taken is left out of the count: it is holding this
            // very place, and counting it would refuse the request it belongs to.
            $holdsPlace = $course->hasRoomForAnotherStudent(null, $ownQueueEntryId);

            $enrollmentId = DB::table('course_student')->insertGetId([
                'course_id' => $course->id,
                'student_id' => $studentId,
                'status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $payment = $payments->forEnrolment((int) $enrollmentId, $course, $studentId, $holdsPlace);

            return [
                'outcome' => self::REQUESTED,
                'course' => $course,
                'status' => 'pending',
                'payment' => $payment,
            ];
        }, 3);

        // A saved request is the event. What the student and the academy are
        // told about it is dispatched after the row is committed, so the notice
        // cannot describe a request that was rolled back. When this request is
        // part of a larger transaction - a waiting-list claim writes the request
        // and closes the offer together - the notice waits for that transaction
        // as well, which is why it goes through afterCommit then.
        if ($result['outcome'] === self::REQUESTED) {
            $course = $result['course'];

            if (DB::transactionLevel() > 0) {
                DB::afterCommit(function () use ($course, $studentId) {
                    $this->announce($course, $studentId);
                });
            } else {
                $result['copy_sent'] = $this->announce($course, $studentId);
            }
        }

        return $result;
    }

    /**
     * Take up a request that was closed when its link ran out.
     *
     * The same row, the same payment, and a fresh link: a second payment row
     * would be a second charge for the same place. The amount follows the
     * course, though, because no money has been taken yet: a place that got
     * dearer while the request was closed costs the price it costs today, and
     * one that got cheaper costs less. Only money already taken keeps its
     * figure, and a payment that has been paid never comes back here.
     *
     * The site allows a set number of these per student per course, and the
     * academy can allow one more. Past that the site stops offering links and
     * says so, because the decision is the academy's, not the site's.
     *
     * @param  object  $existing  The course_student row, locked.
     * @return array{outcome: string, course: ?Course, status: ?string, payment: ?Payment}
     */
    private function revive(Course $course, int $studentId, $existing, RecordPayment $payments): array
    {
        $allowed = \App\Support\PaymentRules::expiryCap()
            + PaymentLinkEvent::grantsFor($studentId, $course->id);

        if (PaymentLinkEvent::expiriesFor($studentId, $course->id) >= $allowed) {
            return ['outcome' => self::CAPPED, 'course' => $course, 'status' => $existing->status, 'payment' => null];
        }

        DB::table('course_student')
            ->where('id', $existing->id)
            ->update([
                'status' => 'pending',
                'expired_at' => null,
                'rejection_reason' => null,
                'rejection_reason_id' => null,
                'rejection_reason_en' => null,
                'rejection_reason_ar' => null,
                'updated_at' => now(),
            ]);

        $payment = Payment::where('course_student_id', $existing->id)->latest('id')->first();

        if ($payment === null) {
            // A free course has no payment row to reuse, so the request simply
            // stands again: nothing was ever owed.
            return ['outcome' => self::REQUESTED, 'course' => $course, 'status' => 'pending', 'payment' => null];
        }

        $rules = \App\Support\PaymentRules::all();
        $holdsPlace = $course->hasRoomForAnotherStudent((int) $existing->id);

        // The amount comes up to today's price, and the two windows are renewed.
        // The mark that said the old link had been reported is cleared so the
        // new one can be reported in its turn.
        $payments->refreshAmount($payment, $course);

        $payment->forceFill([
            'expired_at' => null,
            'link_expiry_notice_sent_at' => null,
            'hold_expires_at' => $holdsPlace && $rules['seat_hold_hours'] > 0
                ? now()->addHours($rules['seat_hold_hours'])
                : null,
            'pay_link_expires_at' => now()->addHours($rules['link_hours']),
        ])->save();

        return ['outcome' => self::REQUESTED, 'course' => $course, 'status' => 'pending', 'payment' => $payment];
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

    /**
     * Whether the money for this request was taken and not given back.
     */
    private function paidAndNotRefunded(int $enrollmentId): bool
    {
        return Payment::query()
            ->where('course_student_id', $enrollmentId)
            ->where('status', Payment::PAID)
            ->exists();
    }
}
