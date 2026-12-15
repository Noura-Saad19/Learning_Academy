<?php

namespace App\Support;

/**
 * Who pays for a coupon.
 *
 * A coupon takes money off the total a student pays, and the total is the
 * trainer's price plus the academy's share. Somebody has to give that money up,
 * and which one is a decision for the academy, not a fact about the arithmetic.
 * It is held here, in one place, so the decision can change without touching the
 * payment path, the pages or the report:
 *
 * - academy_absorbs: the trainer is paid their price whole and the academy's
 *   share carries the whole discount. A discount larger than the share leaves the
 *   academy's figure negative, which is the honest number: the academy pays the
 *   difference.
 * - pro_rata: both give up the same share of the discount, in proportion to what
 *   they were going to be paid.
 * - academy_capped: the academy carries the discount up to its own share, and
 *   anything beyond that comes off the trainer's price.
 *
 * The active policy is the constant below. Nothing else in the application names
 * a policy: every caller asks this class, so switching it is one line and no
 * stored row changes, because the split of a payment was written when the request
 * was made and this only decides how a discount is shared at that moment.
 */
class CouponAllocation
{
    /** The trainer keeps their price; the academy gives up the discount. */
    public const ACADEMY_ABSORBS = 'academy_absorbs';

    /** Both sides give up the same share of the discount. */
    public const PRO_RATA = 'pro_rata';

    /** The academy carries the discount up to its own share, then the trainer. */
    public const ACADEMY_CAPPED = 'academy_capped';

    /**
     * Whoever wrote the coupon carries its cost: the academy's own coupons come
     * off the academy's share, a trainer's coupons come off that trainer's share
     * and never below zero, with the rest left to the academy.
     */
    public const ISSUER = 'issuer';

    /**
     * The policy in force. One line, and the whole application follows it.
     */
    public const DEFAULT_POLICY = self::ISSUER;

    /**
     * @var string|null
     */
    private static $policy;

    /**
     * The policy in force, or the one a test has put in place.
     */
    public static function policy(): string
    {
        return self::$policy ?: self::DEFAULT_POLICY;
    }

    /**
     * Put a policy in place for the rest of this request. Used by the tests that
     * prove the other two allocations, so the arithmetic of every choice is
     * known before the academy picks one.
     */
    public static function usePolicy(?string $policy): void
    {
        self::$policy = $policy;
    }

    /**
     * Share a discount between the two sides.
     *
     * @param  int  $trainer  The trainer's price, in the smallest unit.
     * @param  int  $commission  The academy's share, in the smallest unit.
     * @param  int  $discount  What the coupon took off, in the smallest unit.
     * @return array{trainer: int, academy: int, policy: string}
     */
    public static function allocate(int $trainer, int $commission, int $discount, string $issuer = 'academy'): array
    {
        $discount = max(0, $discount);

        switch (self::policy()) {
            case self::ISSUER:
                return self::byIssuer($trainer, $commission, $discount, $issuer);

            case self::PRO_RATA:
                return [
                    'trainer' => $trainer - self::proRataPart($trainer, $trainer + $commission, $discount),
                    'academy' => $commission - self::proRataPart($commission, $trainer + $commission, $discount),
                    'policy' => self::PRO_RATA,
                ];

            case self::ACADEMY_CAPPED:
                $fromAcademy = min($discount, max(0, $commission));

                return [
                    'trainer' => $trainer - ($discount - $fromAcademy),
                    'academy' => $commission - $fromAcademy,
                    'policy' => self::ACADEMY_CAPPED,
                ];

            case self::ACADEMY_ABSORBS:
            default:
                return [
                    'trainer' => $trainer,
                    'academy' => $commission - $discount,
                    'policy' => self::ACADEMY_ABSORBS,
                ];
        }
    }

    /**
     * The issuer rule: the academy's own coupon is the academy's to give away, so
     * the trainer is paid whole; a trainer's coupon is the trainer's, so it comes
     * off their share. A discount larger than the trainer's share floors that
     * share at zero and the academy carries the rest - never a negative payout,
     * because a trainer cannot owe the academy for a code the trainer wrote.
     *
     * @return array{trainer: int, academy: int, policy: string}
     */
    private static function byIssuer(int $trainer, int $commission, int $discount, string $issuer): array
    {
        if ($issuer !== 'trainer') {
            return [
                'trainer' => $trainer,
                'academy' => $commission - $discount,
                'policy' => self::ISSUER,
            ];
        }

        $fromTrainer = min($discount, max(0, $trainer));

        return [
            'trainer' => $trainer - $fromTrainer,
            'academy' => $commission - ($discount - $fromTrainer),
            'policy' => self::ISSUER,
        ];
    }

    /**
     * One side's share of the discount, rounded so the two shares add up to the
     * whole discount exactly: the academy's part is what is left, never a second
     * rounding that could leave a piaster unaccounted for.
     */
    private static function proRataPart(int $share, int $whole, int $discount): int
    {
        if ($whole <= 0) {
            return 0;
        }

        return (int) round($discount * $share / $whole);
    }
}
