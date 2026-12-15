<?php

namespace Tests\Feature\Payments;

use App\Models\Payment;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

/**
 * Pressing pay a second time.
 *
 * The first press sends the student to Paymob's checkout. If they come back
 * without paying and press again, the application used to ask Paymob for a
 * second intention carrying the same special_reference, and Paymob answered
 * 400 - which the page showed as "we could not start the payment just now".
 *
 * Now the second press goes back to the intention already made while it is
 * still fresh, and a fresh one, when it is needed, carries its own reference.
 */
class PayRetryTest extends PaymentScenario
{
    private function payKeys(): void
    {
        config([
            'services.paymob.secret_key' => 'sk_test_key',
            'services.paymob.public_key' => 'pk_test_key',
            'services.paymob.integration_id' => '1234',
        ]);
    }

    private function intentionResponse(string $secret = 'csk_first'): array
    {
        return ['id' => 'int_'.$secret, 'intention_order_id' => 555, 'client_secret' => $secret];
    }

    public function test_the_second_press_goes_back_to_the_intention_already_made(): void
    {
        Mail::fake();
        $this->payKeys();

        Http::fake(['accept.paymob.com/*' => Http::response($this->intentionResponse(), 201)]);

        $payment = $this->requestPlace($this->student(), $this->course());

        $first = $this->post($this->payPostUrl($payment))->assertRedirect();
        $second = $this->post($this->payPostUrl($payment))->assertRedirect();

        $this->assertSame($first->headers->get('Location'), $second->headers->get('Location'));

        // one intention, not two
        Http::assertSentCount(1);

        $this->assertSame('csk_first', $payment->fresh()->intention_client_secret);
        $this->assertNotNull($payment->fresh()->intention_made_at);
    }

    public function test_an_intention_past_its_window_is_replaced(): void
    {
        Mail::fake();
        $this->payKeys();

        Http::fake([
            'accept.paymob.com/*' => Http::sequence()
                ->push($this->intentionResponse('csk_first'), 201)
                ->push($this->intentionResponse('csk_second'), 201),
        ]);

        $payment = $this->requestPlace($this->student(), $this->course());

        $this->post($this->payPostUrl($payment))->assertRedirect();

        // past the window this application allows (config/services.php)
        $this->travel((int) config('services.paymob.intention_minutes') + 1)->minutes();

        $second = $this->post($this->payPostUrl($payment))->assertRedirect();

        $this->assertStringContainsString('csk_second', (string) $second->headers->get('Location'));
        Http::assertSentCount(2);
        $this->assertSame('csk_second', $payment->fresh()->intention_client_secret);
    }

    public function test_each_intention_carries_its_own_reference(): void
    {
        Mail::fake();
        $this->payKeys();

        Http::fake([
            'accept.paymob.com/*' => Http::sequence()
                ->push($this->intentionResponse('csk_first'), 201)
                ->push($this->intentionResponse('csk_second'), 201),
        ]);

        $payment = $this->requestPlace($this->student(), $this->course());

        $this->post($this->payPostUrl($payment))->assertRedirect();
        $this->travel(60)->minutes();
        $this->post($this->payPostUrl($payment))->assertRedirect();

        $references = [];
        Http::assertSent(function ($request) use (&$references, $payment) {
            $references[] = $request['special_reference'];

            return true;
        });

        $this->assertCount(2, $references);
        $this->assertNotSame($references[0], $references[1]);
        $this->assertStringStartsWith('payment-'.$payment->id.'-', $references[0]);
        $this->assertStringStartsWith('payment-'.$payment->id.'-', $references[1]);
    }

    public function test_a_duplicate_reference_refusal_says_so_in_the_students_words(): void
    {
        Mail::fake();
        $this->payKeys();

        Http::fake(['accept.paymob.com/*' => Http::response([
            'special_reference' => ['special reference must be unique'],
        ], 400)]);

        $payment = $this->requestPlace($this->student(), $this->course());

        $this->from($this->payUrl($payment))
            ->post($this->payPostUrl($payment))
            ->assertRedirect($this->payUrl($payment))
            ->assertSessionHasErrors(['payment' => __('payments.errors.start_duplicate')]);

        $this->assertNull($payment->fresh()->intention_client_secret);
    }

    public function test_a_refused_integration_says_so_in_the_students_words(): void
    {
        Mail::fake();
        $this->payKeys();

        Http::fake(['accept.paymob.com/*' => Http::response([
            'detail' => 'Integration ID/Name does not exist in our system .',
        ], 404)]);

        $payment = $this->requestPlace($this->student(), $this->course());

        $this->from($this->payUrl($payment))
            ->post($this->payPostUrl($payment))
            ->assertSessionHasErrors(['payment' => __('payments.errors.start_integration')]);
    }

    public function test_a_gateway_outage_says_so_in_the_students_words(): void
    {
        Mail::fake();
        $this->payKeys();

        Http::fake(['accept.paymob.com/*' => Http::response('upstream error', 503)]);

        $payment = $this->requestPlace($this->student(), $this->course());

        $this->from($this->payUrl($payment))
            ->post($this->payPostUrl($payment))
            ->assertSessionHasErrors(['payment' => __('payments.errors.start_unavailable')]);
    }

    public function test_an_amount_change_throws_the_stored_intention_away(): void
    {
        Mail::fake();
        $this->payKeys();

        Http::fake([
            'accept.paymob.com/*' => Http::sequence()
                ->push($this->intentionResponse('csk_first'), 201)
                ->push($this->intentionResponse('csk_second'), 201),
        ]);

        $course = $this->course(['price' => 1500]);
        $payment = $this->requestPlace($this->student(), $course);

        $this->post($this->payPostUrl($payment))->assertRedirect();

        // the course price moves under the stored intention
        $course->forceFill(['price' => 1700])->save();

        $second = $this->post($this->payPostUrl($payment))->assertRedirect();

        $this->assertStringContainsString('csk_second', (string) $second->headers->get('Location'));
        Http::assertSentCount(2);
    }

    public function test_the_callback_still_finds_the_payment_through_the_new_reference(): void
    {
        Mail::fake();

        $payment = $this->requestPlace($this->student(), $this->course());

        $transaction = $this->transaction([
            'order' => ['id' => null, 'merchant_order_id' => 'payment-'.$payment->id.'-a1b2c3d4'],
        ]);

        $this->sendCallback($transaction, $this->signature($transaction))->assertOk();

        $this->assertSame(Payment::PAID, $payment->fresh()->status);
    }
}
