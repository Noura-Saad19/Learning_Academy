<?php

namespace App\Services\Payments;

use App\Models\Payment;
use App\Notifications\PaymentLinkExpired;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * Tell the student when the pay link we emailed has stopped working.
 *
 * The link is a signed address with an expiry, so once it passes there is no
 * page to open and nothing on the site that says so: the message in the
 * student's inbox simply stops working. This finds those payments and says it
 * once, on the site and by email.
 *
 * Only money that is still owed is worth a notice. A paid or refunded payment
 * has nothing left to do with a pay link, and telling its student that a link
 * expired would suggest something went wrong when nothing did.
 *
 * The row is marked before the notice is dispatched, and the mark is claimed
 * with a conditional update, so the five-minute run cannot tell the same
 * student twice - not on the next run, and not from two runs overlapping.
 */
class ExpirePayLinks
{
    /**
     * @return int How many students were told by this run.
     */
    public function handle(?Carbon $now = null): int
    {
        $now = $now ?: now();
        $told = 0;

        Payment::query()
            ->whereNotIn('status', [Payment::PAID, Payment::REFUNDED])
            ->whereNull('link_expiry_notice_sent_at')
            ->whereNotNull('pay_link_expires_at')
            ->where('pay_link_expires_at', '<=', $now)
            ->with(['student', 'course'])
            ->orderBy('id')
            ->chunkById(200, function ($payments) use ($now, &$told) {
                foreach ($payments as $payment) {
                    $claimed = Payment::whereKey($payment->id)
                        ->whereNull('link_expiry_notice_sent_at')
                        ->update(['link_expiry_notice_sent_at' => $now]);

                    // Somebody else took this one: another run of the command,
                    // or the same payment in a page this loop has already read.
                    if ($claimed === 0) {
                        continue;
                    }

                    $told++;

                    $student = $payment->student;

                    if ($student === null) {
                        continue;
                    }

                    try {
                        $student->notify(
                            (new PaymentLinkExpired($payment))
                                ->locale($student->locale ?: config('app.locale'))
                        );
                    } catch (Throwable $exception) {
                        // The link is expired whether or not the notice went
                        // out, and the mark above keeps a failing address from
                        // being tried again every five minutes for ever.
                        report($exception);
                    }
                }
            });

        return $told;
    }
}
