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
            // works out what a place costs: the course fee, and whatever a
            // coupon takes off it. A request starts with no coupon, so this is
            // the course fee itself.
            'amount' => CourseFee::full($course),
            'currency' => $rules['currency'],
            'status' => Payment::UNPAID,
            'gateway' => Payment::GATEWAY_PAYMOB,
            'hold_expires_at' => $holdsPlace && $holdHours > 0 ? $now->copy()->addHours($holdHours) : null,
            'pay_link_expires_at' => $now->copy()->addHours($linkHours),
        ]);
    }
}
