<?php

namespace App\Services\Payments;

use App\Models\Admin;
use App\Models\Course;
use App\Models\Payment;
use App\Models\PaymentLinkEvent;
use App\Models\Student;
use App\Services\AuditLog;
use App\Support\Money;
use App\Support\PaymentRules;
use Illuminate\Support\Facades\DB;

/**
 * What the academy does by hand when a link is the problem.
 *
 * Two decisions, both of them a person's rather than the site's: send a fresh
 * link now, or allow one more expiry past the cap the site enforces. Neither
 * one touches the count of what the site did: the count keeps saying how many
 * times the site closed a request, and the grant sits beside it as a separate
 * row. A reset would make the record lie.
 */
class ReissuePaymentLink
{
    public const ISSUED = 'issued';

    public const GRANTED = 'granted';

    /** No request for this student on this course. */
    public const NO_REQUEST = 'no_request';

    /** The request has no money on it, so there is no link to send. */
    public const NO_PAYMENT = 'no_payment';

    /** The money is settled, so there is nothing left to pay for. */
    public const SETTLED = 'settled';

    /**
     * Put a working link on the request, and bring the request back if the last
     * link closed it.
     *
     * The amount follows the course, because no money has been taken yet: a
     * fresh link is a fresh quote at today's price. A payment already paid or
     * refunded is refused above, so its figure is never touched.
     */
    public function issue(Student $student, int $courseId, Admin $admin): string
    {
        return DB::transaction(function () use ($student, $courseId, $admin) {
            $row = DB::table('course_student')
                ->where('student_id', $student->id)
                ->where('course_id', $courseId)
                ->lockForUpdate()
                ->first();

            if ($row === null) {
                return self::NO_REQUEST;
            }

            $payment = Payment::where('course_student_id', $row->id)->latest('id')->first();

            if ($payment === null) {
                return self::NO_PAYMENT;
            }

            if ($payment->isSettled()) {
                return self::SETTLED;
            }

            $course = Course::find($courseId);
            $rules = PaymentRules::all();

            DB::table('course_student')
                ->where('id', $row->id)
                ->update([
                    'status' => 'pending',
                    'expired_at' => null,
                    'rejection_reason' => null,
                    'rejection_reason_id' => null,
                    'rejection_reason_en' => null,
                    'rejection_reason_ar' => null,
                    'updated_at' => now(),
                ]);

            $holdsPlace = $course !== null && $course->hasRoomForAnotherStudent((int) $row->id);

            $oldAmount = $course === null ? null : app(RecordPayment::class)->refreshAmount($payment, $course);

            $payment->forceFill([
                'expired_at' => null,
                'link_expiry_notice_sent_at' => null,
                'hold_expires_at' => $holdsPlace && $rules['seat_hold_hours'] > 0
                    ? now()->addHours($rules['seat_hold_hours'])
                    : null,
                'pay_link_expires_at' => now()->addHours($rules['link_hours']),
            ])->save();

            PaymentLinkEvent::record(PaymentLinkEvent::ISSUED, $payment, $admin->id);

            $changes = [
                'course' => ['old' => null, 'new' => $course !== null ? $course->name : (string) $courseId],
            ];

            // When the price moved while the request waited, the new link asks
            // for the new figure, and the log says so rather than leaving a
            // changed amount to be found.
            if ($oldAmount !== null) {
                $changes['amount'] = [
                    'old' => \App\Support\Money::minor($oldAmount),
                    'new' => \App\Support\Money::minor((int) $payment->amount),
                ];
            }

            app(AuditLog::class)->record('payment_link_issued', 'student', $student->getKey(), $student->name, $changes);

            return self::ISSUED;
        }, 3);
    }

    /**
     * Allow one more expiry past the cap. The count of expiries is left alone.
     */
    public function grant(Student $student, int $courseId, Admin $admin): string
    {
        return DB::transaction(function () use ($student, $courseId, $admin) {
            $row = DB::table('course_student')
                ->where('student_id', $student->id)
                ->where('course_id', $courseId)
                ->lockForUpdate()
                ->first();

            if ($row === null) {
                return self::NO_REQUEST;
            }

            $payment = Payment::where('course_student_id', $row->id)->latest('id')->first();

            if ($payment === null) {
                return self::NO_PAYMENT;
            }

            PaymentLinkEvent::record(PaymentLinkEvent::GRANTED, $payment, $admin->id);

            $course = Course::find($courseId);

            app(AuditLog::class)->record('payment_expiry_allowed', 'student', $student->getKey(), $student->name, [
                'course' => ['old' => null, 'new' => $course !== null ? $course->name : (string) $courseId],
            ]);

            return self::GRANTED;
        }, 3);
    }
}
