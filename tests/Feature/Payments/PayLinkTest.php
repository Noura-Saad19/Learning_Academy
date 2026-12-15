<?php

namespace Tests\Feature\Payments;

use App\Models\Payment;
use Illuminate\Support\Facades\Mail;

/**
 * The address in the email.
 *
 * It is signed, so it cannot be made up from a payment id, and it expires, so
 * an old message is not a way in for ever. Opening it shows the fee and the way
 * to pay it; it never marks anything paid by itself.
 */
class PayLinkTest extends PaymentScenario
{
    public function test_the_link_opens_the_payment_page(): void
    {
        Mail::fake();

        $course = $this->course(['name' => 'Laravel From Scratch', 'price' => 1500]);
        $payment = $this->requestPlace($this->student('Mona Ibrahim'), $course);

        $response = $this->get($this->payUrl($payment));

        $response->assertOk();
        $response->assertSee('Laravel From Scratch');
        $response->assertSee('1,500.00 EGP');
        $response->assertSee('Mona Ibrahim');
        $response->assertSee('Unpaid');
        $response->assertSee('name="_token"', false);
    }

    public function test_the_page_reads_in_arabic_for_an_arabic_reader(): void
    {
        Mail::fake();

        $payment = $this->requestPlace($this->student(), $this->course());

        $response = $this->withLocale('ar')->get($this->payUrl($payment));

        $response->assertOk();
        $response->assertSee('ادفع مقابل مقعدك');
        $response->assertSee('غير مدفوعة');
        $response->assertSee('1,500.00 ج.م');
    }

    public function test_the_link_stops_working_when_it_expires(): void
    {
        Mail::fake();

        $payment = $this->requestPlace($this->student(), $this->course());
        $url = $this->payUrl($payment);

        $this->get($url)->assertOk();

        // the link was given 72 hours
        $this->travel(73)->hours();

        $this->get($url)->assertForbidden();

        // and nothing was marked paid by any of it
        $this->assertSame(Payment::UNPAID, $payment->fresh()->status);
    }

    public function test_a_link_with_an_edited_payment_id_is_refused(): void
    {
        Mail::fake();

        $mine = $this->requestPlace($this->student('First Student', 'first@example.com'), $this->course());
        $other = $this->requestPlace($this->student('Second Student', 'second@example.com'), $this->course(['name' => 'Advanced PHP']));

        // the signature belongs to the first payment, so pointing it at the
        // second one is not a link anybody can use
        $tampered = str_replace('/pay/'.$mine->id, '/pay/'.$other->id, $this->payUrl($mine));

        $this->get($tampered)->assertForbidden();
    }

    public function test_an_unsigned_link_to_a_payment_is_refused(): void
    {
        Mail::fake();

        $payment = $this->requestPlace($this->student(), $this->course());

        $this->get(route('payments.show', ['payment' => $payment->id]))->assertForbidden();
    }

    public function test_a_paid_payment_cannot_be_paid_again_from_the_page(): void
    {
        Mail::fake();

        $payment = $this->requestPlace($this->student(), $this->course());

        $this->post($this->simulateUrl($payment))->assertRedirect();

        $paid = $payment->fresh();
        $this->assertSame(Payment::PAID, $paid->status);

        // the page says it is done, and offers no second payment
        $this->get($this->payUrl($paid))->assertOk()->assertSee('This place is paid for');

        // posting the pay address again goes back to the status page instead of
        // asking the gateway for another intention
        \Illuminate\Support\Facades\Http::fake();

        $this->post($this->payPostUrl($paid))->assertRedirect(route('payments.return', ['payment' => $paid->id]));

        \Illuminate\Support\Facades\Http::assertNothingSent();
        $this->assertSame(Payment::PAID, $paid->fresh()->status);
    }

    public function test_the_page_offers_no_payment_when_live_and_the_gateway_has_no_keys(): void
    {
        Mail::fake();

        config([
            'services.paymob.mode' => 'live',
            'services.paymob.secret_key' => null,
            'services.paymob.public_key' => null,
            'services.paymob.integration_id' => null,
        ]);

        $payment = $this->requestPlace($this->student(), $this->course());

        $this->get($this->payUrl($payment))
            ->assertOk()
            ->assertSee('Online payment is not set up on this site yet', false)
            ->assertDontSee('Pay 1,500.00 EGP');
    }

    /**
     * Test mode without keys is the local setup the README describes: the
     * coupon field and the simulation are the page, and neither needs a key.
     */
    public function test_test_mode_without_keys_still_offers_the_coupon_field_and_the_simulation(): void
    {
        Mail::fake();

        config([
            'services.paymob.mode' => 'test',
            'services.paymob.secret_key' => null,
            'services.paymob.public_key' => null,
            'services.paymob.integration_id' => null,
        ]);

        $payment = $this->requestPlace($this->student(), $this->course());

        $this->get($this->payUrl($payment))
            ->assertOk()
            ->assertSee('Coupon code')
            ->assertSee('Pay 1,500.00 EGP')
            ->assertDontSee('Online payment is not set up on this site yet');
    }
}
