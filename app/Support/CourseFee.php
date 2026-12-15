<?php

namespace App\Support;

use App\Models\Coupon;
use App\Models\Course;

/**
 * What a place costs, and who the money belongs to.
 *
 * One place works it out: the trainer's price, the academy's commission on top
 * of it, and what a coupon takes off the total. The enrolment request writes the
 * amount through here, the pay page prints it through here, and a coupon changes
 * it through here, so a discount can never become a second price list that
 * drifts from what the gateway is asked to take.
 *
 * The student is told one figure, the total. The split between the trainer and
 * the academy is written on the payment row when the request is made, and no
 * student page reads it.
 *
 * Amounts are in the currency's smallest unit, which is what the payments table
 * stores and what the gateway is asked for: 150000 is EGP 1,500.00.
 */
class CourseFee
{
    /**
     * The trainer's price, before the academy's share: what the trainer earns
     * for the place.
     */
    public static function trainerPrice(Course $course): int
    {
        // The price is stored whole, in the currency's units, so the smallest
        // unit the gateway is asked for is a hundred of them.
        return (int) $course->price * 100;
    }

    /**
     * The academy's share of one place, as a percentage of the trainer's price.
     *
     * Read from the course's category when the request is made, and stored on
     * the payment from then on: a rate changed today does not reach back into a
     * place that was already quoted, charged, refunded or invoiced.
     */
    public static function commissionRate(Course $course): float
    {
        $category = $course->relationLoaded('category') ? $course->category : $course->Category;

        return $category === null ? 0.0 : (float) $category->commission_rate;
    }

    /**
     * The academy's share, in the smallest unit. Rounded to the unit, so the
     * total on the page is the total the gateway is asked for.
     */
    public static function commission(Course $course): int
    {
        $rate = self::commissionRate($course);

        if ($rate <= 0) {
            return 0;
        }

        return (int) round(self::trainerPrice($course) * $rate / 100);
    }

    /**
     * What the student pays: the trainer's price plus the academy's share. This
     * is the one figure any student-facing page may print.
     */
    public static function full(Course $course): int
    {
        return self::trainerPrice($course) + self::commission($course);
    }

    /**
     * The quote as one array, for the row that has to keep it.
     *
     * @return array{trainer: int, rate: float, commission: int, total: int}
     */
    public static function quote(Course $course): array
    {
        $trainer = self::trainerPrice($course);
        $rate = self::commissionRate($course);
        $commission = self::commission($course);

        return [
            'trainer' => $trainer,
            'rate' => $rate,
            'commission' => $commission,
            'total' => $trainer + $commission,
        ];
    }

    /**
     * What the coupon takes off this course's fee, in the smallest unit.
     *
     * The discount comes off the academy's share, not the trainer's, so it is
     * taken off the total the student pays - which is the same thing, because
     * the total is the trainer's price plus the academy's share.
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

    /**
     * The split of one payment, as the academy's books need it: what the trainer
     * is paid, what the academy keeps, and the total that was actually charged.
     *
     * The coupon's share is decided in one place, App\Support\CouponAllocation,
     * so which side gives up the discount is a policy and not a scattering of
     * arithmetic. The figures are reported as they come out, negatives included:
     * a clamped zero would pay the trainer out of another course's income without
     * saying so.
     *
     * @return array{trainer: int, commission: int, discount: int, academy: int, total: int, policy: string}
     */
    public static function split(int $trainer, int $commission, int $discount, int $total, string $issuer = 'academy'): array
    {
        $allocation = CouponAllocation::allocate($trainer, $commission, $discount, $issuer);

        return [
            'trainer' => $allocation['trainer'],
            'commission' => $commission,
            'discount' => $discount,
            'academy' => $allocation['academy'],
            'total' => $total,
            'policy' => $allocation['policy'],
        ];
    }
}
