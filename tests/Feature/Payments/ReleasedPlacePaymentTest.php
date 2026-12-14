<?php

namespace Tests\Feature\Payments;

use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

/**
 * A place that went back to the course cannot be paid for.
 *
 * The hold window and the link window are two separate settings, and the link
 * is normally the longer one: 48 hours of hold against a 72 hour link. So for a
 * day after the place has been released, the emailed link still opens the page.
 * What must not happen is money being taken for a place that is no longer
 * there, whichever way the student reaches the payment.
 */
class ReleasedPlacePaymentTest extends PaymentScenario
{
    /**
     * The case the two windows create on their own: the hold has run out and
     * the link still has a day to go.
     */
    private function releasedButLinkAlive(): Payment
    {
        Mail::fake();

        $student = $this->student();
        $course = $this->course(['name' => 'Laravel Basics']);

        $payment = $this->requestPlace($student, $course);

        // the hold goes back to the course, and the link keeps working
        $this->travel(49)->hours();
        $this->artisan('payments:release-expired')->assertExitCode(0);

        $released = $payment->fresh();
        $this->assertNotNull($released->expired_at, 'The place was not released, so this test proves nothing.');
        $this->assertTrue($released->pay_link_expires_at->isFuture(), 'The link is dead too, so this is not the 48/72 case.');

        return $released;
    }

    public function test_the_page_offers_no_payment_once_the_place_is_released(): void
    {
        $payment = $this->releasedButLinkAlive();

        $response = $this->get($this->payUrl($payment))->assertOk();

        // one state, said once: the place went back, nothing was charged
        $response->assertSee('The place was released');
        $response->assertSee('Nothing has been charged');

        // and no offer to pay: no button, no promise that paying still works,
        // no test-mode stand-in for the bank
        $response->assertDontSee('Pay 1,500.00 EGP');
        $response->assertDontSee('You can still pay');
        $response->assertDontSee('Simulate a successful payment');
        $response->assertDontSee($this->payPostUrl($payment), false);
        $response->assertDontSee($this->simulateUrl($payment), false);
    }

    public function test_posting_the_pay_address_directly_is_refused(): void
    {
        $payment = $this->releasedButLinkAlive();

        Http::fake();

        $this->post($this->payPostUrl($payment))
            ->assertSessionHasErrors('payment');

        // nothing was asked of the gateway, and the money is still owed by
        // nobody: the row is unpaid, its place is gone
        Http::assertNothingSent();
        $this->assertSame(Payment::UNPAID, $payment->fresh()->status);
        $this->assertNull($payment->fresh()->gateway_reference);
    }

    public function test_the_test_mode_stand_in_refuses_a_released_place(): void
    {
        $payment = $this->releasedButLinkAlive();

        $this->post($this->simulateUrl($payment))->assertNotFound();

        $this->assertSame(Payment::UNPAID, $payment->fresh()->status);
        $this->assertNull($payment->fresh()->paid_at);
    }

    public function test_the_enrollments_row_offers_no_pay_link_once_the_place_is_released(): void
    {
        $payment = $this->releasedButLinkAlive();

        $student = $payment->student;

        $this->actingAs($student, 'student')
            ->get(route('student.enrollments'))
            ->assertOk()
            ->assertDontSee(__('student.enrollments.pay_now'))
            ->assertSee(__('payments.states.unpaid_expired'));
    }

    public function test_a_held_place_is_still_payable(): void
    {
        Mail::fake();

        $payment = $this->requestPlace($this->student(), $this->course(['name' => 'Laravel Basics']));

        $this->get($this->payUrl($payment))
            ->assertOk()
            ->assertSee('Pay 1,500.00 EGP')
            ->assertDontSee('The place was released');

        $this->assertTrue($payment->fresh()->canBePaid());
    }

    public function test_a_request_that_never_held_a_place_stays_payable(): void
    {
        Mail::fake();

        // one place, so the second request holds nothing and has no hold at all
        $course = $this->course(['name' => 'Laravel Basics', 'capacity' => 1]);
        $first = $this->student('First Student', 'first@example.com');
        $second = $this->student('Second Student', 'second@example.com');

        $this->requestPlace($first, $course);
        $waiting = $this->requestPlace($second, $course);

        $this->assertNull($waiting->hold_expires_at);

        // past the hold window and still inside the link window, a payment that
        // never held a place is still worth paying: it buys a place in the
        // queue, not a seat, so nothing has been taken from it
        $this->travel(49)->hours();

        $this->assertTrue($waiting->fresh()->canBePaid());
        $this->get($this->payUrl($waiting->fresh()))->assertOk()->assertSee('Pay 1,500.00 EGP');
    }
}
