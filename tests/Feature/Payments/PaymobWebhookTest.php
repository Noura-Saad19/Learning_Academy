<?php

namespace Tests\Feature\Payments;

use App\Models\Payment;
use Illuminate\Support\Facades\Mail;

/**
 * The gateway's word is the only thing that marks a payment paid.
 *
 * Paymob signs the transaction it sends, with a secret only the two of us have,
 * over twenty named fields in a fixed order. A callback that carries that
 * signature is believed; one that does not is refused, and a student who comes
 * back to the return address has proved nothing at all.
 */
class PaymobWebhookTest extends PaymentScenario
{
    public function test_a_signed_success_callback_marks_the_payment_paid(): void
    {
        Mail::fake();

        $payment = $this->requestPlace($this->student(), $this->course());
        $payment->forceFill(['gateway_order_id' => '555'])->save();

        $transaction = $this->transaction();

        $this->sendCallback($transaction, $this->signature($transaction))
            ->assertOk()
            ->assertSee('ok');

        $paid = $payment->fresh();
        $this->assertSame(Payment::PAID, $paid->status);
        $this->assertNotNull($paid->paid_at);
        // the gateway's transaction id, kept for a refund or a dispute later
        $this->assertSame('987654', $paid->gateway_reference);
    }

    public function test_a_callback_with_a_wrong_signature_changes_nothing(): void
    {
        Mail::fake();

        $payment = $this->requestPlace($this->student(), $this->course());
        $payment->forceFill(['gateway_order_id' => '555'])->save();

        $transaction = $this->transaction();

        // signed with the wrong secret, which is what a forged callback is
        $this->sendCallback($transaction, $this->signature($transaction, 'not-our-secret'))
            ->assertStatus(401);

        $this->assertSame(Payment::UNPAID, $payment->fresh()->status);
        $this->assertNull($payment->fresh()->paid_at);
    }

    public function test_a_callback_with_no_signature_changes_nothing(): void
    {
        Mail::fake();

        $payment = $this->requestPlace($this->student(), $this->course());
        $payment->forceFill(['gateway_order_id' => '555'])->save();

        $this->sendCallback($this->transaction())->assertStatus(401);

        $this->assertSame(Payment::UNPAID, $payment->fresh()->status);
    }

    public function test_a_callback_signed_with_an_edited_amount_changes_nothing(): void
    {
        Mail::fake();

        $payment = $this->requestPlace($this->student(), $this->course());
        $payment->forceFill(['gateway_order_id' => '555'])->save();

        // the honest callback, then one field changed after it was signed
        $transaction = $this->transaction();
        $hmac = $this->signature($transaction);
        $transaction['amount_cents'] = 100;

        $this->sendCallback($transaction, $hmac)->assertStatus(401);

        $this->assertSame(Payment::UNPAID, $payment->fresh()->status);
    }

    public function test_a_signed_callback_for_another_amount_is_not_a_payment_of_this_debt(): void
    {
        Mail::fake();

        $payment = $this->requestPlace($this->student(), $this->course());
        $payment->forceFill(['gateway_order_id' => '555'])->save();

        // properly signed, but for one pound instead of the fee
        $transaction = $this->transaction(['amount_cents' => 100]);

        $this->sendCallback($transaction, $this->signature($transaction))->assertOk();

        $this->assertSame(Payment::UNPAID, $payment->fresh()->status);
    }

    public function test_the_success_return_address_on_its_own_does_not_mark_the_payment_paid(): void
    {
        Mail::fake();

        $payment = $this->requestPlace($this->student(), $this->course());

        // the browser coming back with the query string Paymob appends
        $this->get(route('payments.return', ['payment' => $payment->id]).'?success=true&id=987654&amount_cents=150000')
            ->assertOk()
            ->assertSee('Waiting for the bank to confirm');

        $this->assertSame(Payment::UNPAID, $payment->fresh()->status);
        $this->assertNull($payment->fresh()->paid_at);
    }

    public function test_a_repeated_callback_keeps_the_first_time_it_was_paid(): void
    {
        Mail::fake();

        $payment = $this->requestPlace($this->student(), $this->course());
        $payment->forceFill(['gateway_order_id' => '555'])->save();

        $transaction = $this->transaction();
        $this->sendCallback($transaction, $this->signature($transaction))->assertOk();

        $first = $payment->fresh()->paid_at;

        $this->travel(10)->minutes();
        $this->sendCallback($transaction, $this->signature($transaction))->assertOk();

        $this->assertTrue($first->equalTo($payment->fresh()->paid_at));
    }

    public function test_a_signed_failure_marks_the_attempt_failed(): void
    {
        Mail::fake();

        $payment = $this->requestPlace($this->student(), $this->course());
        $payment->forceFill(['gateway_order_id' => '555'])->save();

        $transaction = $this->transaction(['success' => false, 'data' => ['message' => 'Declined']]);

        $this->sendCallback($transaction, $this->signature($transaction))->assertOk();

        $this->assertSame(Payment::FAILED, $payment->fresh()->status);
        $this->assertNull($payment->fresh()->paid_at);
    }

    public function test_a_callback_that_is_still_pending_decides_nothing(): void
    {
        Mail::fake();

        $payment = $this->requestPlace($this->student(), $this->course());
        $payment->forceFill(['gateway_order_id' => '555'])->save();

        $transaction = $this->transaction(['pending' => true, 'success' => false]);

        $this->sendCallback($transaction, $this->signature($transaction))->assertOk();

        $this->assertSame(Payment::UNPAID, $payment->fresh()->status);
    }

    public function test_a_callback_for_an_unknown_order_is_answered_and_changes_nothing(): void
    {
        Mail::fake();

        $payment = $this->requestPlace($this->student(), $this->course());

        $transaction = $this->transaction(['order' => ['id' => 999999, 'merchant_order_id' => 'someone-else']]);

        // answered rather than refused: Paymob retries anything it does not get
        // a 2xx for, and retrying will not make the order ours
        $this->sendCallback($transaction, $this->signature($transaction))
            ->assertOk()
            ->assertSee('unknown order');

        $this->assertSame(Payment::UNPAID, $payment->fresh()->status);
    }

    public function test_our_own_reference_finds_the_payment_when_the_order_id_is_not_stored(): void
    {
        Mail::fake();

        $payment = $this->requestPlace($this->student(), $this->course());

        // the student never got as far as the checkout, so no order id was kept
        $this->assertNull($payment->gateway_order_id);

        $transaction = $this->transaction([
            'order' => ['id' => 555, 'merchant_order_id' => 'payment-'.$payment->id],
        ]);

        $this->sendCallback($transaction, $this->signature($transaction))->assertOk();

        $this->assertSame(Payment::PAID, $payment->fresh()->status);
    }

    public function test_the_documented_field_order_is_the_one_that_is_signed(): void
    {
        // Paymob's own worked example, from the HMAC page: twenty values joined
        // with nothing between them, in this order.
        $obj = $this->transaction([
            'amount_cents' => 100,
            'created_at' => '2020-03-25T18:39:44.719228',
            'id' => 2556706,
            'integration_id' => 6741,
            'order' => ['id' => 4778239, 'merchant_order_id' => 'x'],
            'owner' => 4705,
            'source_data' => ['pan' => '2346', 'sub_type' => 'MasterCard', 'type' => 'card'],
        ]);

        $this->assertSame(
            '1002020-03-25T18:39:44.719228EGPfalsefalse25567066741truefalsefalsefalsetruefalse47782394705false2346MasterCardcardtrue',
            $this->signable($obj)
        );
    }
}
