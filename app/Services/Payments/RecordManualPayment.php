<?php

namespace App\Services\Payments;

use App\Models\Admin;
use App\Models\Course;
use App\Models\Payment;
use App\Models\Student;
use App\Services\AuditLog;
use App\Support\CourseFee;
use Illuminate\Support\Facades\DB;

/**
 * Money the academy took at the desk.
 *
 * The row it writes is the same row a gateway payment writes, because
 * everything that reads money reads that row: the student's own page, the
 * revenue report, the refund control and the invoice. What is different is what
 * it says about itself: source manual, the method, the reference, the day it
 * came in, and the admin who recorded it.
 *
 * The amount is the amount received, not the list price. Cash and instalments
 * do not always match what the course costs, and a row that quietly corrected
 * the figure to the price would be wrong about the academy's money.
 */
class RecordManualPayment
{
    public const RECORDED = 'recorded';

    /** The money on this request is already in, so this is not a second receipt. */
    public const ALREADY_PAID = 'already_paid';

    /** Nothing to record against: no request for this student on this course. */
    public const NO_REQUEST = 'no_request';

    /**
     * @param  array{amount: int, method: string, received_on: string, reference: ?string}  $data
     */
    public function handle(Student $student, Course $course, array $data, Admin $admin): array
    {
        return DB::transaction(function () use ($student, $course, $data, $admin) {
            $row = DB::table('course_student')
                ->where('student_id', $student->id)
                ->where('course_id', $course->id)
                ->lockForUpdate()
                ->first();

            if ($row === null) {
                return ['outcome' => self::NO_REQUEST, 'payment' => null];
            }

            $payment = Payment::where('course_student_id', $row->id)->latest('id')->first();

            if ($payment !== null && $payment->isSettled()) {
                return ['outcome' => self::ALREADY_PAID, 'payment' => $payment];
            }

            $receivedAt = \Illuminate\Support\Carbon::parse($data['received_on'])->startOfDay();

            $attributes = [
                'student_id' => $student->id,
                'course_id' => $course->id,
                'amount' => (int) $data['amount'],
                'currency' => $payment !== null ? $payment->currency : \App\Support\PaymentRules::currency(),
                'status' => Payment::PAID,
                'source' => Payment::SOURCE_MANUAL,
                'method' => $data['method'],
                'reference' => $data['reference'] ?? null,
                'recorded_by' => $admin->id,
                // No gateway took this, and the columns that describe a gateway
                // stay empty so nothing can read them as one.
                'gateway' => null,
                'gateway_reference' => null,
                'paid_at' => $receivedAt,
                // The place is settled, so no hold and no expiry are left on it.
                'hold_expires_at' => null,
                'expired_at' => null,
            ];

            if ($payment === null) {
                $payment = Payment::create($attributes + ['course_student_id' => $row->id]);
            } else {
                $payment->forceFill($attributes)->save();
            }

            app(AuditLog::class)->record('manual_payment_recorded', 'student', $student->getKey(), $student->name, [
                'course' => ['old' => null, 'new' => $course->name],
                'amount' => ['old' => null, 'new' => \App\Support\Money::minor((int) $data['amount'])],
                'method' => ['old' => null, 'new' => $data['method']],
            ]);

            return ['outcome' => self::RECORDED, 'payment' => $payment];
        }, 3);
    }

    /**
     * What the form starts with: the course fee as it stands, in major units.
     */
    public function suggestedAmount(Course $course): int
    {
        return intdiv(CourseFee::full($course), 100);
    }
}
