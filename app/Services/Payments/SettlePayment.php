<?php

namespace App\Services\Payments;

use App\Models\Admin;
use App\Models\Payment;
use App\Notifications\PaymentFailed;
use App\Notifications\PaymentReceived;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * The one place a payment's money state changes.
 *
 * Every caller - the verified webhook and the test-mode button - comes through
 * here, so "paid" means the same thing whichever way it was reached, and a
 * repeat never overwrites the first time it happened.
 *
 * The student hears about it from here as well, because the change of state is
 * the event: a notice written anywhere else could describe a payment that was
 * rolled back, or be written twice for one payment. Each method says whether it
 * was the call that changed the state, and only that call tells anybody.
 */
class SettlePayment
{
    /**
     * Mark the money as taken.
     *
     * @return bool True when this call is what changed it, false when the money
     *              is already settled: a second callback for the same
     *              transaction, or a late one for a payment refunded since.
     */
    public function markPaid(Payment $payment, ?string $transactionId = null, ?Carbon $paidAt = null): bool
    {
        $changed = DB::transaction(function () use ($payment, $transactionId, $paidAt) {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->first();

            // Settled, not just paid: a callback that arrives after the academy
            // gave the money back must not take it again. Paymob retries what it
            // is not answered for, so the duplicate success for a refunded
            // payment is a message that arrives late, not a second payment.
            if ($locked === null || $locked->isSettled()) {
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

        // After the commit, never inside it: a queued notice dispatched from
        // inside the transaction could be picked up by a worker and write a row
        // for a payment whose change was then rolled back. A second callback
        // returns false above, so the student and the admins are told once.
        if ($changed) {
            $this->announcePaid($payment);
        }

        return $changed;
    }

    /**
     * The gateway answered and refused, or the attempt never completed.
     */
    public function markFailed(Payment $payment): bool
    {
        $changed = DB::transaction(function () use ($payment) {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->first();

            // Money already taken is not undone by a later failed attempt, and
            // a second failed callback for the same attempt is not a second
            // failure to tell the student about.
            if ($locked === null || $locked->isSettled() || $locked->status === Payment::FAILED) {
                return false;
            }

            $locked->status = Payment::FAILED;
            $locked->save();

            return true;
        });

        if ($changed) {
            $this->announceFailed($payment);
        }

        return $changed;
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

    /**
     * The student, whose money arrived, and every admin, who answers the request
     * the fee belongs to.
     */
    private function announcePaid(Payment $payment): void
    {
        $payment = $payment->fresh(['student', 'course']);

        if ($payment === null) {
            return;
        }

        $recipients = [];

        if ($payment->student !== null) {
            $recipients[] = $payment->student;
        }

        foreach (Admin::query()->get(['id', 'email', 'locale']) as $admin) {
            $recipients[] = $admin;
        }

        foreach ($recipients as $recipient) {
            try {
                $recipient->notify(
                    (new PaymentReceived($payment))
                        ->locale($recipient->locale ?: config('app.locale'))
                );
            } catch (Throwable $exception) {
                // One reader who cannot be reached must not cost the others
                // their notice, and must not fail a payment that is settled.
                report($exception);
            }
        }
    }

    /**
     * The student only: the academy lost nothing, and the place is still there.
     */
    private function announceFailed(Payment $payment): void
    {
        $payment = $payment->fresh(['student', 'course']);

        if ($payment === null || $payment->student === null) {
            return;
        }

        $student = $payment->student;

        try {
            $student->notify(
                (new PaymentFailed($payment))->locale($student->locale ?: config('app.locale'))
            );
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
