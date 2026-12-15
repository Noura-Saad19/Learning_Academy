<?php

namespace App\Services\Payments;

use App\Models\Course;
use App\Models\Payment;
use App\Support\CourseFee;
use App\Support\PaymentRules;
use Illuminate\Support\Carbon;

/**
 * Write the payment row that goes with an enrolment request.
 *
 * It is created the moment the student asks for a place, because the money is
 * due then: the academy's approval is about capacity and eligibility, not about
 * whether the fee has been paid. The amount is copied from the course here and
 * nowhere else, so no page or form can say what a place costs.
 */
class RecordPayment
{
    /**
     * Bring an unpaid payment's amount up to the price as it stands now.
     *
     * The amount on a payment is a quote for money that has not been taken yet,
     * so it follows the course: a place that got dearer while the student was
     * deciding costs the new price, and one that got cheaper costs the new lower
     * price. A coupon already on the payment keeps working - the discount is
     * worked out again from the new fee, so a code that took 20% off still takes
     * 20% off.
     *
     * Money already taken is a different thing and is never touched here: a
     * paid or refunded payment keeps the amount it was actually paid at.
     *
     * @return int|null  The old amount when it changed, null when it did not.
     */
    public function refreshAmount(Payment $payment, Course $course): ?int
    {
        if ($payment->isSettled()) {
            return null;
        }

        $coupon = optional($payment->redemption)->coupon;
        $amount = CourseFee::payable($course, $coupon);

        if ($amount <= 0 || $amount === (int) $payment->amount) {
            return null;
        }

        $old = (int) $payment->amount;

        $payment->forceFill(['amount' => $amount])->save();

        return $old;
    }

    /**
     * @param  bool  $holdsPlace  Whether the course had a free place for this
     *                            request to hold. A request that arrives when
     *                            the course is full waits in the queue without
     *                            holding anything, which is what it did before
     *                            payments existed.
     *
     * @return Payment|null  Null for a course that costs nothing. A payment row
     *                       exists to record money a gateway takes, and a free
     *                       course takes none: a row of zero would be counted by
     *                       the revenue report as a payment that happened, and
     *                       would put the request on a hold that can expire for
     *                       money nobody owes.
     */
    public function forEnrolment(int $courseStudentId, Course $course, int $studentId, bool $holdsPlace): ?Payment
    {
        if (CourseFee::full($course) <= 0) {
            return null;
        }

        $quote = CourseFee::quote($course);

        $now = Carbon::now();

        // The academy's own rules when it has set them, the configured ones
        // otherwise: App\Support\PaymentRules is the one place that decides.
        $rules = PaymentRules::all();
        $holdHours = $rules['seat_hold_hours'];
        $linkHours = $rules['link_hours'];

        return Payment::create([
            'course_student_id' => $courseStudentId,
            'student_id' => $studentId,
            'course_id' => $course->id,
            // The fee comes from App\Support\CourseFee, the one place that
            // works out what a place costs: the trainer's price plus the
            // academy's share, and whatever a coupon takes off it. A request
            // starts with no coupon, so this is the full price itself.
            'amount' => $quote['total'],
            // The split is written here, with the amount it belongs to, so a
            // rate changed next month cannot rewrite what this place cost or who
            // the money belonged to.
            'trainer_amount' => $quote['trainer'],
            'commission_rate' => $quote['rate'],
            'commission_amount' => $quote['commission'],
            'currency' => $rules['currency'],
            'status' => Payment::UNPAID,
            'gateway' => Payment::GATEWAY_PAYMOB,
            'hold_expires_at' => $holdsPlace && $holdHours > 0 ? $now->copy()->addHours($holdHours) : null,
            'pay_link_expires_at' => $now->copy()->addHours($linkHours),
        ]);
    }
}
