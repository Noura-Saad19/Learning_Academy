<?php

namespace App\Support;

use App\Models\Coupon;
use App\Models\Course;

/**
 * What a place costs.
 *
 * One place works it out: the course fee, the coupon on the payment, and the
 * difference between them. The enrolment request writes the amount through
 * here, the pay page prints it through here, and a coupon changes it through
 * here, so a discount can never become a second price list that drifts from
 * what the gateway is asked to take.
 *
 * Amounts are in the currency's smallest unit, which is what the payments table
 * stores and what the gateway is asked for: 150000 is EGP 1,500.00.
 */
class CourseFee
{
    /**
     * The fee before anything comes off it.
     */
    public static function full(Course $course): int
    {
        // The fee is stored whole, in the currency's units, so the smallest
        // unit the gateway is asked for is a hundred of them.
        return (int) $course->price * 100;
    }

    /**
     * What the coupon takes off this course's fee, in the smallest unit.
     *
     * A percentage is rounded down, so the academy never gives back more than
     * the code says, and a sum is never more than the fee itself.
     */
    public static function discount(Course $course, ?Coupon $coupon): int
    {
        if ($coupon === null) {
            return 0;
        }

        $full = self::full($course);

        if ($full <= 0) {
            return 0;
        }

        if ($coupon->isPercent()) {
            return min($full, intdiv($full * (int) $coupon->value, 100));
        }

        return min($full, (int) $coupon->value * 100);
    }

    /**
     * What is left to pay.
     */
    public static function payable(Course $course, ?Coupon $coupon = null): int
    {
        return self::full($course) - self::discount($course, $coupon);
    }
}
