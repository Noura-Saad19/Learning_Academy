<?php

namespace App\Services\Payments;

use App\Models\Payment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * The one place a payment's money state changes.
 *
 * Every caller - the verified webhook and the test-mode button - comes through
 * here, so "paid" means the same thing whichever way it was reached, and a
 * repeat never overwrites the first time it happened.
 */
class SettlePayment
{
    /**
     * Mark the money as taken.
     *
     * @return bool True when this call is what changed it, false when it was
     *              already paid (a second callback for the same transaction).
     */
    public function markPaid(Payment $payment, ?string $transactionId = null, ?Carbon $paidAt = null): bool
    {
        return DB::transaction(function () use ($payment, $transactionId, $paidAt) {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->first();

            if ($locked === null || $locked->status === Payment::PAID) {
                return false;
            }

            $locked->status = Payment::PAID;
            $locked->paid_at = $paidAt ?: now();

            if (filled($transactionId)) {
                $locked->gateway_reference = (string) $transactionId;
            }

            $locked->save();

            return true;
        });
    }

    /**
     * The gateway answered and refused, or the attempt never completed.
     */
    public function markFailed(Payment $payment): bool
    {
        return DB::transaction(function () use ($payment) {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->first();

            // Money already taken is not undone by a later failed attempt.
            if ($locked === null || $locked->isSettled()) {
                return false;
            }

            $locked->status = Payment::FAILED;
            $locked->save();

            return true;
        });
    }

    /**
     * The academy gave the money back.
     */
    public function markRefunded(Payment $payment): bool
    {
        return DB::transaction(function () use ($payment) {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->first();

            if ($locked === null || $locked->status === Payment::REFUNDED) {
                return false;
            }

            $locked->status = Payment::REFUNDED;
            $locked->save();

            return true;
        });
    }
}
