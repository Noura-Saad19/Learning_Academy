<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\WaitingListEntry;
use App\Services\Payments\ApplyCoupon;
use App\Services\Payments\PaymobGateway;
use App\Services\Payments\SettlePayment;
use App\Services\WaitingList\WaitingList;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Exceptions\PaymentRefusedException;
use Throwable;

/**
 * The pages a student pays on, and the endpoint the gateway answers on.
 *
 * Nothing here decides that a payment succeeded except the gateway's own signed
 * callback (or, in test mode, the button that stands in for it). A student who
 * comes back to the return address has proved nothing: that address is a
 * redirect their browser followed, and anyone can type it.
 */
class PaymentController extends Controller
{
    /**
     * The page the emailed link opens: the course, the amount and a way to pay.
     */
    public function show(Payment $payment)
    {
        $payment->loadMissing(['course', 'student', 'redemption']);

        // Money that has not been taken yet follows the course: if the price
        // moved while the link was waiting, the page asks for the price it
        // stands at now. A payment already paid is never touched.
        if ($payment->course !== null) {
            $was = app(\App\Services\Payments\RecordPayment::class)->refreshAmount($payment, $payment->course);

            // The amount moved - a coupon was applied or removed - so the
            // intention made for the old figure must not be reused.
            if ($was !== null) {
                $payment->forceFill(['intention_client_secret' => null, 'intention_made_at' => null])->save();
            }
        }

        return view('payments.show')->with($this->page() + [
            'payment' => $payment,
            'payUrl' => $this->signedPost($payment, 'payments.pay'),
            'simulateUrl' => $this->signedPost($payment, 'payments.simulate'),
            'couponUrl' => $this->signedPost($payment, 'payments.coupon.apply'),
            'couponRemoveUrl' => $this->signedPost($payment, 'payments.coupon.remove'),
            'testMode' => app(PaymobGateway::class)->isTest(),
            'configured' => app(PaymobGateway::class)->isConfigured(),
        ]);
    }

    /**
     * Put a code on the payment the link opened.
     *
     * The link is the credential here, exactly as it is for paying: it is
     * signed and it expires, so only the student holding the message can change
     * what this payment costs. What the code may do - which course, how many
     * uses, whether it has run out - is ApplyCoupon's decision, and the amount
     * it leaves is CourseFee's.
     */
    public function applyCoupon(Request $request, Payment $payment, ApplyCoupon $coupons)
    {
        $payment->loadMissing(['course', 'student']);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:'.Coupon::CODE_MAX],
        ]);

        $outcome = $coupons->apply($payment, $data['code'], $payment->student);

        // A course with no free place: the code is unspent and the student waits
        // in the same queue as everybody else, on the page that says so.
        if ($outcome === ApplyCoupon::WAITING) {
            app(WaitingList::class)->join($payment->course, $payment->student, WaitingListEntry::SOURCE_COUPON);

            return back()->with('status', __('payments.coupon.waiting'));
        }

        if (! in_array($outcome, [ApplyCoupon::APPLIED, ApplyCoupon::ENROLLED], true)) {
            return back()->withErrors(['code' => __('payments.coupon.errors.'.$outcome)]);
        }

        return back()->with('status', __(
            $outcome === ApplyCoupon::ENROLLED ? 'payments.coupon.enrolled' : 'payments.coupon.applied',
            ['code' => (string) $payment->fresh()->couponCode()]
        ));
    }

    /**
     * Take the code back off, so the student owes the full fee again.
     */
    public function removeCoupon(Payment $payment, ApplyCoupon $coupons)
    {
        if (! $coupons->remove($payment)) {
            return back()->withErrors(['code' => __('payments.coupon.errors.not_applied')]);
        }

        return back()->with('status', __('payments.coupon.removed'));
    }

    /**
     * Ask Paymob for an intention and send the student to its checkout.
     */
    public function pay(Request $request, Payment $payment, PaymobGateway $gateway)
    {
        $payment->loadMissing(['course', 'student']);

        if ($payment->isSettled()) {
            return redirect(route('payments.return', ['payment' => $payment->id]));
        }

        // The place this payment was holding has gone back to the course. Its
        // link can still be alive, because the link window is the longer of the
        // two settings, so this is the rule that stops money being taken for a
        // place that no longer exists. The page has already stopped offering
        // the button; this is the same answer for anyone posting the address
        // directly.
        if ($payment->hasExpired()) {
            return back()->withErrors(['payment' => __('payments.errors.place_released')]);
        }

        if (! $gateway->isConfigured()) {
            return back()->withErrors(['payment' => __('payments.errors.not_configured')]);
        }

        // The intention is built from the row, so the row is brought to today's
        // price first: the gateway must never be asked for a figure the course
        // no longer costs.
        if ($payment->course !== null) {
            $was = app(\App\Services\Payments\RecordPayment::class)->refreshAmount($payment, $payment->course);

            // The amount moved - a coupon was applied or removed - so the
            // intention made for the old figure must not be reused.
            if ($was !== null) {
                $payment->forceFill(['intention_client_secret' => null, 'intention_made_at' => null])->save();
            }
        }

        // A student who came back from the checkout without paying presses the
        // same button again. Asking Paymob for a second intention for the same
        // order is what used to fail - a 400, shown as "we could not start the
        // payment just now" - so while the intention made a moment ago is still
        // within its window, the browser goes back to that one instead.
        $live = $payment->liveIntentionSecret();

        if ($live !== null) {
            return redirect()->away($gateway->checkoutUrl($live));
        }

        try {
            $intention = $gateway->createIntention($payment);
        } catch (PaymentRefusedException $exception) {
            // The log line stays, and the page gets the sentence that belongs
            // to this refusal rather than the general one.
            report($exception);

            return back()->withErrors(['payment' => __($exception->messageKey())]);
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors(['payment' => __('payments.errors.start_failed')]);
        }

        // The intention is the handle the callback will carry, so it is kept
        // before the browser leaves for the checkout.
        $payment->forceFill([
            'gateway' => Payment::GATEWAY_PAYMOB,
            'gateway_reference' => $intention['intention_id'] ?: $payment->gateway_reference,
            'gateway_order_id' => $intention['order_id'] ?: $payment->gateway_order_id,
            'intention_client_secret' => $intention['client_secret'],
            'intention_made_at' => now(),
        ])->save();

        return redirect()->away($gateway->checkoutUrl($intention['client_secret']));
    }

    /**
     * Where Paymob sends the browser back to. It shows what is known and
     * changes nothing: the payment is marked paid by the callback, never here.
     */
    public function returned(Payment $payment)
    {
        $payment->loadMissing(['course', 'student']);

        return view('payments.return')->with($this->page() + [
            'payment' => $payment,
            'testMode' => app(PaymobGateway::class)->isTest(),
        ]);
    }

    /**
     * The test-mode stand-in for the gateway's callback.
     *
     * It exists because a laptop on XAMPP has no address Paymob can reach, so
     * the real callback can never arrive there. It is registered only in test
     * mode, and it refuses to run again in live mode even if the route is
     * somehow still there.
     */
    public function simulate(Request $request, Payment $payment, PaymobGateway $gateway, SettlePayment $settle)
    {
        abort_unless($gateway->isTest(), 404);

        // A payment of nothing is not a payment. The test button stands in for
        // the bank's confirmation, and there is no bank and no money here: a
        // zero-amount row must never be settled, by this route or any other.
        abort_if((int) $payment->amount <= 0, 404);

        // And a released place is not a place. The button that leads here is
        // not shown on an expired payment, so this is the same rule for a
        // stored address: settling one would record money for a place that went
        // back to the course.
        abort_if($payment->hasExpired(), 404);

        $payment->loadMissing('course');

        if (! $payment->isSettled()) {
            $settle->markPaid($payment, 'test-mode-'.$payment->id);
        }

        return redirect(route('payments.return', ['payment' => $payment->id]));
    }

    /**
     * Paymob's transaction callback.
     *
     * The signature is checked before anything in the body is believed. A
     * callback that fails it is refused and changes nothing; one that passes it
     * is the only thing in this application that can mark a payment paid.
     */
    public function webhook(Request $request, PaymobGateway $gateway, SettlePayment $settle)
    {
        $payload = json_decode((string) $request->getContent(), true);

        if (! is_array($payload) || ! is_array($payload['obj'] ?? null)) {
            return response('ignored', 200);
        }

        $transaction = $payload['obj'];

        if (! $gateway->verifyTransactionHmac($transaction, $request->query('hmac'))) {
            Log::warning('A Paymob callback arrived with a signature that does not match', [
                'order_id' => data_get($transaction, 'order.id'),
                'transaction_id' => data_get($transaction, 'id'),
            ]);

            return response('invalid signature', 401);
        }

        $payment = $this->findPayment($transaction);

        if ($payment === null) {
            Log::warning('A Paymob callback arrived for an order this site does not know', [
                'order_id' => data_get($transaction, 'order.id'),
                'merchant_order_id' => data_get($transaction, 'order.merchant_order_id'),
            ]);

            // Answered, not refused: Paymob retries anything it does not get a
            // 2xx for, and retrying will not make an unknown order known.
            return response('unknown order', 200);
        }

        // A callback that names a different amount than the one we asked for is
        // not a payment of this debt, whatever else it says.
        if ((int) data_get($transaction, 'amount_cents') !== $payment->amountInMinorUnits()) {
            Log::error('A Paymob callback carried an amount that does not match the payment', [
                'payment_id' => $payment->id,
                'expected' => $payment->amountInMinorUnits(),
                'received' => data_get($transaction, 'amount_cents'),
            ]);

            return response('amount mismatch', 200);
        }

        if (data_get($transaction, 'is_refunded') === true) {
            $settle->markRefunded($payment);

            return response('ok', 200);
        }

        // Still being processed: there is nothing to decide yet.
        if (data_get($transaction, 'pending') === true) {
            return response('ok', 200);
        }

        if (data_get($transaction, 'success') === true) {
            $settle->markPaid($payment, (string) data_get($transaction, 'id'));
        } else {
            $settle->markFailed($payment);
        }

        return response('ok', 200);
    }

    /**
     * The payment this callback is about: Paymob's own order id when it is
     * stored, and our reference in the order otherwise.
     */
    private function findPayment(array $transaction): ?Payment
    {
        $orderId = data_get($transaction, 'order.id');

        if ($orderId !== null && $orderId !== '') {
            $payment = Payment::where('gateway_order_id', (string) $orderId)->first();

            if ($payment !== null) {
                return $payment;
            }
        }

        $reference = (string) data_get($transaction, 'order.merchant_order_id', '');

        if (preg_match('/^payment-(\d+)(?:-[a-z0-9]+)?$/', $reference, $matches)) {
            return Payment::find((int) $matches[1]);
        }

        return null;
    }

    /**
     * A POST target on the pay page: signed with the same expiry as the link
     * that opened it, so the form cannot be replayed from somewhere else.
     */
    private function signedPost(Payment $payment, string $route): ?string
    {
        if ($payment->pay_link_expires_at === null || $payment->pay_link_expires_at->isPast()) {
            return null;
        }

        return \Illuminate\Support\Facades\URL::temporarySignedRoute(
            $route,
            $payment->pay_link_expires_at,
            ['payment' => $payment->id]
        );
    }

    /**
     * What the shared public layout reads on every page.
     */
    private function page(): array
    {
        return [
            'set' => Setting::first(),
            'setting' => Setting::select('logo', 'favicon')->first(),
            'Category' => Category::select('id', 'name')->get(),
        ];
    }
}
