<?php

namespace App\Services\Payments;

use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\Course;
use App\Models\Payment;
use App\Models\Student;
use App\Services\DecideEnrollment;
use App\Support\CourseFee;
use Illuminate\Support\Facades\DB;

/**
 * The one place a coupon changes what a student owes.
 *
 * It answers with a reason rather than throwing, because every refusal is a
 * sentence the pay page has to print: an expired code, one that is used up,
 * one for another course. Nothing here decides a price: the amount comes from
 * App\Support\CourseFee, so a coupon is never a second pricing path.
 *
 * A coupon is applied to the payment that already exists for the request, and
 * the gateway is asked for the discounted amount when the student pays. The
 * webhook compares the callback against the amount stored on the payment, so
 * the two cannot disagree: a callback carrying the old, undiscounted amount is
 * refused as an amount mismatch.
 */
class ApplyCoupon
{
    /** The code was good and is now on the payment. */
    public const APPLIED = 'applied';

    /** No coupon carries that code. */
    public const MISSING = 'missing';

    /** The academy has switched the code off. */
    public const INACTIVE = 'inactive';

    /** The code's window has not opened yet. */
    public const NOT_STARTED = 'not_started';

    /** The code's window has closed. */
    public const EXPIRED = 'expired';

    /** The code is for another course. */
    public const WRONG_COURSE = 'wrong_course';

    /** Every use the code allowed has been taken. */
    public const USED_UP = 'used_up';

    /** This student has already used this code. */
    public const ALREADY_USED = 'already_used';

    /** This payment already has a coupon; codes do not stack. */
    public const STACKED = 'stacked';

    /** The money is settled, so there is nothing left to discount. */
    public const SETTLED = 'settled';

    /** The code would leave nothing to pay, which is not a charge we can take. */
    public const COVERS_ALL = 'covers_all';

    /** The course is archived or still waiting for the academy, so it is shut. */
    public const COURSE_CLOSED = 'course_closed';

    /** The course has no free place, so the student waits like everybody else. */
    public const WAITING = 'waiting';

    /** A code that covers the whole fee enrolled the student on the spot. */
    public const ENROLLED = 'enrolled';

    /** A trainer's coupon the academy has not approved yet. */
    public const NOT_APPROVED = 'not_approved';

    /** A trainer's coupon on somebody else's course. */
    public const ANOTHER_TRAINERS_COURSE = 'another_trainers_course';

    /**
     * Put a code on a payment.
     *
     * Everything that decides whether the code may be used happens under one
     * lock on the payment row and one on the coupon row, so two students
     * redeeming the last use at the same moment cannot both get it.
     */
    public function apply(Payment $payment, string $code, ?Student $student = null): string
    {
        $code = Coupon::normalise($code);

        if ($code === '') {
            return self::MISSING;
        }

        return DB::transaction(function () use ($payment, $code, $student) {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->first();

            if ($locked === null) {
                return self::MISSING;
            }

            // Money already taken, or given back, is not discounted after the
            // fact: the student has paid what the academy asked for.
            if ($locked->isSettled()) {
                return self::SETTLED;
            }

            // One code per payment. The unique index on the redemption says the
            // same thing, so a second code cannot be written even by a race.
            if (CouponRedemption::where('payment_id', $locked->id)->exists()) {
                return self::STACKED;
            }

            $coupon = Coupon::where('code', $code)->lockForUpdate()->first();

            if ($coupon === null) {
                return self::MISSING;
            }

            $course = Course::find($locked->course_id);

            $problem = $this->problem($coupon, $locked, $student, $course);

            if ($problem !== null) {
                return $problem;
            }

            $course = Course::find($locked->course_id);

            if ($course === null) {
                return self::MISSING;
            }

            $discount = CourseFee::discount($course, $coupon);

            if ($discount <= 0) {
                return self::COVERS_ALL;
            }

            // A code may cover the whole fee. Nothing is left to charge, so the
            // gateway is never asked: the coupon settles the payment itself and
            // the use is written.
            $covered = $discount >= $locked->amount;
            $amountOff = $covered ? (int) $locked->amount : $discount;

            // A code that covers the whole fee is the academy's answer as well
            // as its money, so it opens only the door the course already has
            // open, and only for a place that is actually free.
            if ($covered) {
                if ($course->isArchived() || $course->isPending()) {
                    return self::COURSE_CLOSED;
                }

                $enrolmentId = (int) $locked->course_student_id;

                if (! Course::whereKey($course->id)->lockForUpdate()->first()
                    ->hasRoomForAnotherStudent($enrolmentId)) {
                    // No free place: the code does not conjure one. The request
                    // leaves the academy's queue and the student waits where
                    // everybody else waits, with the code unspent.
                    DB::table('course_student')->where('id', $enrolmentId)->delete();
                    $locked->delete();

                    return self::WAITING;
                }
            }

            CouponRedemption::create([
                'coupon_id' => $coupon->id,
                'payment_id' => $locked->id,
                'student_id' => $locked->student_id,
                'course_id' => $locked->course_id,
                'code' => $coupon->code,
                // What the fee actually lost: a code worth more than the fee
                // takes off the fee and no more, so the record never claims a
                // discount that was not given.
                'amount_off' => $amountOff,
            ]);

            $locked->amount = $locked->amount - $amountOff;
            $locked->save();

            if (! $covered) {
                return self::APPLIED;
            }

            // Settled by the coupon, and the reference says so: this row is
            // not money the gateway took, and a report that counted it as a
            // payment would be counting nothing.
            app(SettlePayment::class)->markPaid($locked, 'coupon:'.$coupon->code);

            // The money is settled, so the academy's answer is not a separate
            // decision any more: the student is on the course now, the place is
            // theirs, and they are told. The approval runs here, under the same
            // lock that just counted the room, so the place cannot be taken
            // between the count and the enrolment.
            $decision = app(DecideEnrollment::class)
                ->handle((int) $locked->course_id, (int) $locked->student_id, 'approve');

            return $decision === DecideEnrollment::FULL ? self::APPLIED : self::ENROLLED;
        }, 3);
    }

    /**
     * Take the code back off a payment and give the use back with it.
     *
     * @return bool True when a coupon was on the payment and is now gone.
     */
    public function remove(Payment $payment): bool
    {
        return DB::transaction(function () use ($payment) {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->first();

            if ($locked === null || $locked->isSettled()) {
                return false;
            }

            $redemption = CouponRedemption::where('payment_id', $locked->id)->lockForUpdate()->first();

            if ($redemption === null) {
                return false;
            }

            // What was taken off goes back exactly, from the redemption rather
            // than from the course fee as it stands now.
            $locked->amount = $locked->amount + $redemption->amount_off;
            $locked->save();

            $redemption->delete();

            return true;
        }, 3);
    }

    /**
     * Why this coupon may not be used on this payment, or null when it may.
     */
    private function problem(Coupon $coupon, Payment $payment, ?Student $student, ?Course $course = null): ?string
    {
        // A trainer's coupon is the academy's money spent on the trainer's
        // terms, so it waits for the academy's approval before it can be used.
        if (! $coupon->isApproved()) {
            return self::NOT_APPROVED;
        }

        // And it is for that trainer's own courses: a code that takes money off
        // one trainer's course cannot be spent on another trainer's.
        if ($coupon->isTrainerOwned()
            && $course !== null
            && (int) $coupon->trainer_id !== (int) $course->trainer_id) {
            return self::ANOTHER_TRAINERS_COURSE;
        }

        if (! $coupon->is_active) {
            return self::INACTIVE;
        }

        if (! $coupon->hasStarted()) {
            return self::NOT_STARTED;
        }

        if ($coupon->hasEnded()) {
            return self::EXPIRED;
        }

        // A code tied to one course is not a code for another.
        if ($coupon->course_id !== null && (int) $coupon->course_id !== (int) $payment->course_id) {
            return self::WRONG_COURSE;
        }

        if ($coupon->isUsedUp()) {
            return self::USED_UP;
        }

        // One use per student, so a code cannot be spent twice by one person
        // on two requests.
        if ($student !== null && $this->usedBy($coupon, $student, $payment)) {
            return self::ALREADY_USED;
        }

        return null;
    }

    /**
     * Whether this student already holds a live use of the coupon somewhere
     * other than this payment.
     */
    private function usedBy(Coupon $coupon, Student $student, Payment $payment): bool
    {
        return CouponRedemption::live()
            ->where('coupon_id', $coupon->id)
            ->where('student_id', $student->id)
            ->where('payment_id', '!=', $payment->id)
            ->exists();
    }
}
