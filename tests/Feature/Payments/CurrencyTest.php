<?php

namespace Tests\Feature\Payments;

use App\Mail\EnrollmentSubmitted;
use App\Support\Money;
use Illuminate\Support\Facades\Mail;

/**
 * One currency, written the same way everywhere.
 *
 * The fee is in Egyptian pounds and every page says so: the catalogue, the
 * course page, the admin list, the emails, the payment page and the button that
 * takes the money. App\Support\Money is the one place that decides it, so a
 * change there changes all of them and nothing can drift back to dollars.
 */
class CurrencyTest extends PaymentScenario
{
    public function test_the_catalogue_and_the_course_page_show_pounds(): void
    {
        Mail::fake();

        $course = $this->course(['name' => 'Laravel From Scratch', 'price' => 4299]);
        $category = $course->category;

        $this->get(route('front.courses.category', $category->id))
            ->assertOk()
            ->assertSee('4,299.00 EGP');

        $this->get(route('front.show', [$category->id, $course->id]))
            ->assertOk()
            ->assertSee('4,299.00 EGP');
    }

    public function test_the_admin_course_list_and_form_speak_in_pounds(): void
    {
        Mail::fake();

        $this->course(['name' => 'Laravel From Scratch', 'price' => 4299]);
        $this->admin();

        $this->get(route('admin.courses.index'))
            ->assertOk()
            ->assertSee('4,299.00 EGP')
            ->assertDontSee('$4,299');

        $this->get(route('admin.courses.create'))
            ->assertOk()
            ->assertSee('Whole pounds', false);
    }

    public function test_the_payment_page_and_the_pay_button_show_the_amount_in_pounds(): void
    {
        Mail::fake();

        $payment = $this->requestPlace($this->student(), $this->course(['price' => 4299]));

        $this->get($this->payUrl($payment))
            ->assertOk()
            ->assertSee('4,299.00 EGP')
            ->assertSee('Pay 4,299.00 EGP');
    }

    /**
     * A fresh checkout: .env from .env.example, so no Paymob keys at all.
     *
     * Test mode is the documented way to try the site locally, and it does not
     * need keys: the simulation stands in for the gateway. So the fee is
     * readable, the coupon field is offered and the button is the test one.
     */
    public function test_without_gateway_keys_test_mode_still_offers_the_coupon_and_the_simulation(): void
    {
        Mail::fake();

        config([
            'services.paymob.mode' => 'test',
            'services.paymob.secret_key' => null,
            'services.paymob.public_key' => null,
            'services.paymob.integration_id' => null,
        ]);

        $payment = $this->requestPlace($this->student(), $this->course(['price' => 4299]));

        $this->get($this->payUrl($payment))
            ->assertOk()
            // the fee is still readable, in pounds
            ->assertSee('4,299.00 EGP')
            // the coupon field is there to try with
            ->assertSee('Coupon code')
            // and the button is the simulation, which says so
            ->assertSee('Pay 4,299.00 EGP')
            ->assertSee('This is a simulation in test mode')
            // nothing claims the site cannot take a payment
            ->assertDontSee('Online payment is not set up on this site yet');
    }

    /**
     * Live mode is the other half: with no keys there is no gateway to send a
     * student to, so the page says so and offers no button that would go
     * nowhere.
     */
    public function test_without_gateway_keys_live_mode_offers_no_button(): void
    {
        Mail::fake();

        config([
            'services.paymob.mode' => 'live',
            'services.paymob.secret_key' => null,
            'services.paymob.public_key' => null,
            'services.paymob.integration_id' => null,
        ]);

        $payment = $this->requestPlace($this->student(), $this->course(['price' => 4299]));

        $this->get($this->payUrl($payment))
            ->assertOk()
            ->assertSee('4,299.00 EGP')
            ->assertSee('Online payment is not set up on this site yet')
            ->assertDontSee('Pay 4,299.00 EGP');
    }

    public function test_an_arabic_reader_reads_the_amount_in_arabic(): void
    {
        Mail::fake();

        $payment = $this->requestPlace($this->student(), $this->course(['price' => 4299]));

        $this->withLocale('ar')
            ->get($this->payUrl($payment))
            ->assertOk()
            ->assertSee('4,299.00 ج.م');
    }

    public function test_the_emails_carry_the_currency_too(): void
    {
        $course = $this->course(['name' => 'Laravel From Scratch', 'price' => 4299]);
        $student = $this->student();
        $payment = $this->requestPlace($student, $course);

        $body = (new EnrollmentSubmitted($student, $course, $payment))->render();

        $this->assertStringContainsString('4,299.00 EGP', $body);
    }

    public function test_the_currency_comes_from_one_place(): void
    {
        Mail::fake();

        $this->assertSame('EGP', Money::code());
        $this->assertSame('EGP', Money::label());
        $this->assertSame('4,299 EGP', Money::whole(4299));
        $this->assertSame('4,299.00 EGP', Money::minor(429900));

        // a currency the language files do not translate falls back to its own
        // code, so a change of PAYMENT_CURRENCY still reads correctly
        config(['services.payments.currency' => 'USD']);

        $this->assertSame('USD', Money::label());
        $this->assertSame('4,299 USD', Money::whole(4299));

        $course = $this->course(['price' => 4299]);

        // the price on a page is the total a student pays, printed exactly
        $this->assertSame('4,299.00 USD', $course->formatted_price);
    }
}
