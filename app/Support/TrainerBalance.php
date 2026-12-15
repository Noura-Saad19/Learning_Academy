<?php

namespace App\Support;

use App\Models\Payment;
use App\Models\Payout;
use App\Models\Trainer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * What the academy owes one trainer, worked out from the rows that record it.
 *
 * Nothing is stored: the balance is a question asked of the payments and the
 * payouts every time it is shown, so it cannot drift from either.
 *
 * The sum is one line of arithmetic:
 *
 *   the trainer's share of every payment that was paid
 *   minus the codes that came off the trainer's own share
 *   minus the trainer's part of anything given back
 *   minus what has already been paid out
 *
 * A refund that arrives after a payout is not written back into the payout that
 * was made. The payout stays as it happened and the balance goes negative,
 * which is the truth: the academy paid money it later had to give back, and the
 * next payout carries it.
 *
 * Amounts are in the currency's smallest unit, like the tables they come from.
 */
class TrainerBalance
{
    /**
     * The whole balance, with the pieces that make it up.
     *
     * @return array{earned: int, coupons: int, refunded: int, payouts: int, balance: int}
     */
    public static function summary(Trainer $trainer, ?Carbon $until = null): array
    {
        $earned = 0;
        $coupons = 0;
        $refunded = 0;

        foreach (self::payments($trainer, $until) as $payment) {
            $share = self::share($payment, $trainer);

            // What the place was worth to the trainer before their own codes,
            // then what those codes took off it.
            $before = self::share($payment, $trainer, true);
            $earned += $before;
            $coupons += $before - $share;
            $refunded += self::refundedShare($payment, $share);
        }

        $payouts = (int) Payout::query()
            ->where('trainer_id', $trainer->id)
            ->when($until !== null, function ($query) use ($until) {
                $query->where('paid_at', '<=', $until);
            })
            ->sum('amount');

        return [
            'earned' => $earned,
            'coupons' => $coupons,
            'refunded' => $refunded,
            'payouts' => $payouts,
            'balance' => $earned - $coupons - $refunded - $payouts,
        ];
    }

    /**
     * The payments behind the balance, newest first, with the trainer's own
     * share of each already worked out.
     *
     * @return \Illuminate\Support\Collection<int, Payment>
     */
    public static function payments(Trainer $trainer, ?Carbon $until = null)
    {
        return Payment::query()
            ->join('courses', 'courses.id', '=', 'payments.course_id')
            ->where('courses.trainer_id', $trainer->id)
            ->whereIn('payments.status', [Payment::PAID, Payment::REFUNDED])
            ->whereNotNull('payments.paid_at')
            ->when($until !== null, function ($query) use ($until) {
                $query->where('payments.paid_at', '<=', $until);
            })
            ->orderByDesc('payments.paid_at')
            ->orderByDesc('payments.id')
            ->select('payments.*')
            ->get()
            ->each(function (Payment $payment) use ($trainer) {
                $payment->trainer_share = self::share($payment, $trainer);
            });
    }

    /**
     * The trainer's share of one payment, after the codes that come off it.
     *
     * The payment carries the split it was quoted with (trainer_amount and
     * commission_amount) and the coupon table says what came off. Which side
     * gives up the discount is decided in one place, App\Support\CouponAllocation,
     * so this asks that instead of repeating the rule.
     */
    public static function share(Payment $payment, Trainer $trainer, bool $beforeCodes = false): int
    {
        $discount = (int) DB::table('coupon_redemptions')
            ->where('payment_id', $payment->id)
            ->value('amount_off');

        $issuer = 'academy';

        if ($discount > 0) {
            $owner = DB::table('coupon_redemptions')
                ->join('coupons', 'coupons.id', '=', 'coupon_redemptions.coupon_id')
                ->where('coupon_redemptions.payment_id', $payment->id)
                ->value('coupons.trainer_id');

            // A code the trainer wrote comes off the trainer's share.
            $issuer = $owner !== null && (int) $owner === (int) $trainer->id ? 'trainer' : 'academy';
        }

        // A payment written before the split was stored on the row has no
        // trainer_amount. Reading it as zero would say the trainer earned
        // nothing for a place that was paid for, so the share is worked out
        // from what was charged and the course's own commission rate. It is the
        // best answer the rows can give, and it is only ever used for those old
        // rows: every payment written since carries its own split.
        $trainerAmount = $payment->trainer_amount === null
            ? self::shareFromAmount($payment)
            : (int) $payment->trainer_amount;

        if ($beforeCodes) {
            return $trainerAmount;
        }

        $allocation = CouponAllocation::allocate(
            $trainerAmount,
            (int) $payment->commission_amount,
            $discount,
            $issuer
        );

        return (int) $allocation['trainer'];
    }

    /**
     * The trainer's share of an old payment, from what the student was charged
     * and the course's commission rate: the rate is the course's rate now,
     * because the row never kept the one it was quoted with.
     */
    private static function shareFromAmount(Payment $payment): int
    {
        $amount = (int) $payment->amount;
        $rate = (float) $payment->commission_rate;

        if ($rate <= 0) {
            return $amount;
        }

        return (int) round($amount / (1 + $rate / 100));
    }

    /**
     * The trainer's part of what was given back on one payment.
     *
     * A refund takes back the same proportion of the trainer's share that it
     * takes of what the student paid, which is the only split that stays right
     * when a refund is partial.
     */
    public static function refundedShare(Payment $payment, int $share): int
    {
        $refunds = (int) DB::table('payment_refunds')
            ->where('payment_id', $payment->id)
            ->sum('amount');

        $paid = (int) $payment->amount;

        if ($refunds <= 0 || $paid <= 0) {
            return 0;
        }

        return (int) round($share * min($refunds, $paid) / $paid);
    }
}
