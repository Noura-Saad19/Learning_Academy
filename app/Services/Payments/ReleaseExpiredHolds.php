<?php

namespace App\Services\Payments;

use App\Models\Course;
use App\Models\Payment;
use App\Models\PaymentLinkEvent;
use App\Models\Student;
use App\Notifications\EnrolmentClosedByExpiry;
use App\Services\WaitingList\WaitingList;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Give back the places held by requests that were never paid for.
 *
 * A request holds its place for the window in the configuration. When the
 * window runs out the place goes back to the course and the payment is marked
 * expired - the request itself is left alone, so the student is not quietly
 * rejected and the academy can still answer it.
 *
 * Only a request that is still waiting can lose its hold. Once an admin has
 * approved a student the place is theirs, paid or not, and this never touches
 * it: money is the admin's to chase, not a reason to drop a confirmed student.
 *
 * A request that loses its place is closed, not left waiting: the row is marked
 * expired with the reason written on it, the expiry is written to the ledger
 * that the cap counts, and the student is told once, so they can ask again. A
 * row left pending for ever is one the student cannot act on and cannot re-open,
 * and it is what made asking again answer "you already asked".
 */
class ReleaseExpiredHolds
{
    /**
     * @return int How many payments were marked expired by this run.
     */
    public function handle(?Carbon $now = null): int
    {
        $now = $now ?: now();

        $running = Payment::query()
            ->where('status', Payment::UNPAID)
            ->whereNull('expired_at')
            ->whereNotNull('hold_expires_at')
            ->where('hold_expires_at', '<=', $now)
            ->whereIn('course_student_id', function ($query) {
                $query->select('id')->from('course_student')->where('status', 'pending');
            });

        // Which payments are about to run out, read before they are marked: the
        // courses they were holding a place on are the ones that may now have a
        // place to offer the waiting list.
        $expiring = (clone $running)->get(['id', 'course_id']);

        if ($expiring->isEmpty()) {
            return 0;
        }

        // The same conditions again, so a payment that was settled between the
        // read above and this write is not expired by mistake.
        $expired = Payment::query()
            ->whereIn('id', $expiring->pluck('id'))
            ->where('status', Payment::UNPAID)
            ->whereNull('expired_at')
            ->update([
                'expired_at' => $now,
                'updated_at' => $now,
            ]);

        // The requests those payments belonged to are closed here, with the
        // reason on the row and the expiry on the record, before the places go
        // to anybody else.
        foreach ($expiring as $row) {
            $this->close($row->id, $now);
        }

        // Each place that came back is offered to the front of that course's
        // waiting list, before anybody browsing the site can take it.
        foreach ($expiring->pluck('course_id')->unique()->filter() as $courseId) {
            $course = Course::find($courseId);

            if ($course !== null) {
                app(WaitingList::class)->offerNextPlaces($course);
            }
        }

        return $expired;
    }

    /**
     * Close one request that lost its place.
     *
     * The reason is written on the row in both languages, because the student's
     * list prints the reason of a rejection and this is not the academy's
     * refusal: it is the site saying the link ran out.
     */
    private function close(int $paymentId, Carbon $now): void
    {
        $payment = Payment::with(['course', 'student'])->find($paymentId);

        if ($payment === null) {
            return;
        }

        $closed = DB::table('course_student')
            ->where('id', $payment->course_student_id)
            ->where('status', 'pending')
            ->whereNull('expired_at')
            ->update([
                'status' => 'reject',
                'expired_at' => $now,
                'rejection_reason' => __('messages.enrollments.expired_reason'),
                'rejection_reason_en' => __('messages.enrollments.expired_reason', [], 'en'),
                'rejection_reason_ar' => __('messages.enrollments.expired_reason', [], 'ar'),
                'updated_at' => $now,
            ]);

        if ($closed === 0) {
            return;
        }

        PaymentLinkEvent::record(PaymentLinkEvent::EXPIRED, $payment);

        $student = $payment->student;
        $course = $payment->course;

        if ($student === null || $course === null) {
            return;
        }

        try {
            $student->notify(
                (new EnrolmentClosedByExpiry($student, $course))
                    ->locale($student->locale ?: config('app.locale'))
            );
        } catch (Throwable $exception) {
            // The request is closed whether or not the notice went out; a mail
            // server that is down must not leave the row open.
            report($exception);
        }
    }
}
