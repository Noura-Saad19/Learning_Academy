<?php

namespace App\Services\Payments;

use App\Models\Course;
use App\Models\Payment;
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
     */
    public function forEnrolment(int $courseStudentId, Course $course, int $studentId, bool $holdsPlace): Payment
    {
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
            // The course fee is stored whole, in the currency's units, so the
            // smallest unit the gateway is asked for is a hundred of them.
            'amount' => (int) $course->price * 100,
            'currency' => $rules['currency'],
            'status' => Payment::UNPAID,
            'gateway' => Payment::GATEWAY_PAYMOB,
            'hold_expires_at' => $holdsPlace && $holdHours > 0 ? $now->copy()->addHours($holdHours) : null,
            'pay_link_expires_at' => $now->copy()->addHours($linkHours),
        ]);
    }
}
