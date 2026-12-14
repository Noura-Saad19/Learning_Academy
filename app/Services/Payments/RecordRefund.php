<?php

namespace App\Services\Payments;

use App\Models\Admin;
use App\Models\Payment;
use App\Models\PaymentRefund;
use App\Notifications\PaymentRefunded;
use App\Services\AuditLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * The academy gave the money back, and here is the record of it.
 *
 * The money itself moves outside the site - cash, a bank transfer, or a refund
 * made in Paymob - so nothing here talks to a gateway. What it does is write
 * the account: the amount, how it went back, who recorded it and when, the
 * document's own number, and the payment moved from paid to refunded, which is
 * what takes it out of the revenue report's collected figure and puts it in the
 * refunded one.
 *
 * Only money that was actually taken can be given back. A refund of a payment
 * that was never paid, or one that has already been refunded, changes nothing
 * and says why.
 */
class RecordRefund
{
    /** The payment is not in a state that can be given back. */
    public const NOT_PAID = 'not_paid';

    /** Somebody already recorded a refund for this payment. */
    public const ALREADY = 'already';

    public const RECORDED = 'recorded';

    /**
     * @return array{outcome: string, refund: ?PaymentRefund}
     */
    public function handle(
        Payment $payment,
        int $amount,
        string $method,
        ?string $reference = null,
        ?string $note = null,
        ?Admin $by = null,
        ?string $refundedAt = null
    ): array {
        if (! in_array($method, PaymentRefund::METHODS, true)) {
            $method = PaymentRefund::CASH;
        }

        $outcome = DB::transaction(function () use ($payment, $amount, $method, $reference, $note, $by, $refundedAt) {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->first();

            if ($locked === null) {
                return ['outcome' => self::NOT_PAID, 'refund' => null];
            }

            // Already given back: said before anything else, because the second
            // attempt would otherwise read as "never paid" once the payment has
            // moved to refunded.
            if (PaymentRefund::where('payment_id', $locked->id)->exists()) {
                return ['outcome' => self::ALREADY, 'refund' => null];
            }

            if (! $locked->isPaid()) {
                return ['outcome' => self::NOT_PAID, 'refund' => null];
            }

            // A refund cannot be more than was taken, and the whole payment is
            // the ordinary case: the form defaults to it.
            $amount = max(1, min($amount, (int) $locked->amount));

            $refund = PaymentRefund::create([
                'payment_id' => $locked->id,
                'student_id' => $locked->student_id,
                'course_id' => $locked->course_id,
                'student_name' => $locked->studentName(),
                'course_name' => $locked->courseName(),
                'number' => $this->nextNumber(),
                'amount' => $amount,
                'currency' => $locked->currency,
                'method' => $method,
                'reference' => $reference === null ? null : trim($reference),
                'note' => $note === null ? null : trim($note),
                'recorded_by_admin_id' => $by ? $by->getKey() : null,
                'recorded_by_name' => $by ? (string) $by->username : null,
                'refunded_at' => $refundedAt ? \Illuminate\Support\Carbon::parse($refundedAt) : now(),
            ]);

            app(SettlePayment::class)->markRefunded($locked);

            return ['outcome' => self::RECORDED, 'refund' => $refund];
        }, 3);

        if ($outcome['outcome'] === self::RECORDED) {
            app(AuditLog::class)->record(
                'payment_refunded',
                PaymentRefund::class,
                $outcome['refund']->id,
                $outcome['refund']->number,
                [
                    'amount' => $outcome['refund']->formattedAmount(),
                    'method' => $outcome['refund']->methodLabel(),
                    'reference' => $outcome['refund']->reference,
                ]
            );

            $this->tell($outcome['refund']);
        }

        return $outcome;
    }

    /**
     * The next document number for this year. The row is written inside the
     * same transaction that takes the lock on the payment, and the unique index
     * on the number is the last word if two admins ever record at once.
     */
    private function nextNumber(): string
    {
        $year = now()->format('Y');
        $prefix = 'RF-'.$year.'-';

        $last = PaymentRefund::where('number', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value('number');

        $sequence = 1;

        if (is_string($last) && Str::startsWith($last, $prefix)) {
            $sequence = ((int) substr($last, strlen($prefix))) + 1;
        }

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    /**
     * The student hears it once, in their own language, and a failure to reach
     * them does not undo a refund that already happened.
     */
    private function tell(PaymentRefund $refund): void
    {
        $student = $refund->student;

        if ($student === null) {
            return;
        }

        try {
            $student->notify(
                (new PaymentRefunded($refund))->locale($student->locale ?: config('app.locale'))
            );
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
