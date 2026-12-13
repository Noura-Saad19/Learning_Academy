<?php

namespace Tests\Feature\Payments;

use App\Models\Payment;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

/**
 * Paying on a laptop.
 *
 * There is no public address for Paymob to call back on a machine running
 * XAMPP, so test mode carries a button that stands in for the bank's
 * confirmation. It exists only while the site is on test keys, and it is
 * refused outright when the site is live.
 */
class TestModePaymentTest extends PaymentScenario
{
    public function test_the_page_says_it_is_a_test_payment_and_offers_the_button(): void
    {
        Mail::fake();

        $payment = $this->requestPlace($this->student(), $this->course());

        $this->get($this->payUrl($payment))
            ->assertOk()
            ->assertSee('Test mode')
            ->assertSee('Simulate a successful payment (test mode only)')
            // the form posts to the signed address, which the page writes with
            // the ampersands escaped the way HTML wants them
            ->assertSee(e($this->simulateUrl($payment)), false);
    }

    public function test_the_test_button_marks_the_payment_paid(): void
    {
        Mail::fake();

        $payment = $this->requestPlace($this->student(), $this->course());

        $this->post($this->simulateUrl($payment))
            ->assertRedirect(route('payments.return', ['payment' => $payment->id]));

        $paid = $payment->fresh();
        $this->assertSame(Payment::PAID, $paid->status);
        $this->assertNotNull($paid->paid_at);
        $this->assertSame('test-mode-'.$payment->id, $paid->gateway_reference);

        // and the page it lands on says so
        $this->get(route('payments.return', ['payment' => $payment->id]))
            ->assertOk()
            ->assertSee('Thank you, the payment went through');
    }

    public function test_the_test_button_cannot_be_reached_when_the_site_is_live(): void
    {
        Mail::fake();

        $payment = $this->requestPlace($this->student(), $this->course());

        config(['services.paymob.mode' => 'live']);

        $this->post($this->simulateUrl($payment))->assertNotFound();
        $this->assertSame(Payment::UNPAID, $payment->fresh()->status);
        $this->assertNull($payment->fresh()->paid_at);

        // and the page does not offer it, nor call itself a test
        $this->get($this->payUrl($payment))
            ->assertOk()
            ->assertDontSee('Simulate a successful payment')
            ->assertDontSee('Test mode');
    }

    public function test_asking_to_pay_creates_an_intention_and_sends_the_student_to_the_checkout(): void
    {
        Mail::fake();

        config([
            'services.paymob.secret_key' => 'sk_test_key',
            'services.paymob.public_key' => 'pk_test_key',
            'services.paymob.integration_id' => '1234',
        ]);

        Http::fake([
            'accept.paymob.com/*' => Http::response([
                'id' => 'int_123',
                'intention_order_id' => 555,
                'client_secret' => 'csk_test_secret',
            ], 201),
        ]);

        $course = $this->course(['name' => 'Laravel From Scratch', 'price' => 1500]);
        $payment = $this->requestPlace($this->student(), $course);

        $this->post($this->payPostUrl($payment))
            ->assertRedirect('https://eg.checkout.paymob.com/?publicKey=pk_test_key&clientSecret=csk_test_secret');

        Http::assertSent(function ($request) use ($payment) {
            return $request->url() === 'https://accept.paymob.com/v1/intention/'
                && $request->method() === 'POST'
                && $request->hasHeader('Authorization', 'Token sk_test_key')
                && $request['amount'] === 150000
                && $request['currency'] === 'EGP'
                && $request['payment_methods'] === [1234]
                && $request['special_reference'] === 'payment-'.$payment->id
                && $request['notification_url'] === route('payments.webhook')
                && $request['items'][0]['name'] === 'Laravel From Scratch'
                && $request['items'][0]['amount'] === 150000;
        });

        $sent = $payment->fresh();
        $this->assertSame('int_123', $sent->gateway_reference);
        $this->assertSame('555', $sent->gateway_order_id);
        $this->assertSame(Payment::UNPAID, $sent->status);
    }

    public function test_the_billing_phone_falls_back_to_the_academy_number(): void
    {
        Mail::fake();

        config([
            'services.paymob.secret_key' => 'sk_test_key',
            'services.paymob.public_key' => 'pk_test_key',
            'services.paymob.integration_id' => '1234',
            'services.paymob.billing_phone' => null,
        ]);

        Http::fake(['accept.paymob.com/*' => Http::response(['id' => 'int_1', 'client_secret' => 'csk'], 201)]);

        $payment = $this->requestPlace($this->student('Mona Ibrahim'), $this->course());

        $this->post($this->payPostUrl($payment))->assertRedirect();

        // a student account has no phone number, and Paymob refuses an
        // intention without one, so the academy's own number goes in
        Http::assertSent(function ($request) {
            return $request['billing_data']['phone_number'] === '012025325665'
                && $request['billing_data']['first_name'] === 'Mona'
                && $request['billing_data']['last_name'] === 'Ibrahim';
        });
    }

    public function test_a_refused_intention_is_reported_and_nothing_is_charged(): void
    {
        Mail::fake();

        config([
            'services.paymob.secret_key' => 'sk_test_key',
            'services.paymob.public_key' => 'pk_test_key',
            'services.paymob.integration_id' => '1234',
        ]);

        Http::fake(['accept.paymob.com/*' => Http::response(['detail' => 'Integration ID does not exist'], 404)]);

        $payment = $this->requestPlace($this->student(), $this->course());

        $this->from($this->payUrl($payment))
            ->post($this->payPostUrl($payment))
            ->assertRedirect($this->payUrl($payment))
            ->assertSessionHasErrors('payment');

        $this->assertSame(Payment::UNPAID, $payment->fresh()->status);
        $this->assertNull($payment->fresh()->gateway_reference);
    }
}
