<?php

namespace Tests\Feature\Payments;

use App\Mail\EnrollmentSubmitted;
use App\Notifications\EnrollmentRequested;
use App\Models\Admin;
use App\Models\Payment;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

/**
 * Asking for a place creates the debt.
 *
 * The academy's rule is that the fee is due when the place is asked for, not
 * when an admin answers: the answer is about capacity and eligibility, and the
 * money is a separate record that runs beside it.
 */
class PaymentRequestTest extends PaymentScenario
{
    public function test_a_request_creates_an_unpaid_payment_for_the_course_fee(): void
    {
        Mail::fake();

        $course = $this->course(['price' => 1500]);
        $student = $this->student();

        $payment = $this->requestPlace($student, $course);

        $this->assertSame(Payment::UNPAID, $payment->status);
        // the fee is whole pounds on the course row, and the gateway is asked
        // for piasters
        $this->assertSame(150000, $payment->amount);
        $this->assertSame('EGP', $payment->currency);
        $this->assertSame($course->id, $payment->course_id);
        $this->assertSame($student->id, $payment->student_id);
        $this->assertSame($this->enrollmentId($student, $course), $payment->course_student_id);
        $this->assertSame(Payment::GATEWAY_PAYMOB, $payment->gateway);
        $this->assertNull($payment->paid_at);

        // the request is still a request: paying does not answer it
        $this->assertSame('pending', $this->requestStatus($student, $course));
    }

    public function test_the_place_is_held_for_the_configured_window(): void
    {
        Mail::fake();
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-13 09:00:00'));

        $payment = $this->requestPlace($this->student(), $this->course());

        $this->assertNotNull($payment->hold_expires_at);
        $this->assertSame(48, (int) round(now()->diffInHours($payment->hold_expires_at)));
        $this->assertTrue($payment->holdIsActive());
        $this->assertFalse($payment->hasExpired());
    }

    public function test_the_hold_window_can_be_switched_off(): void
    {
        Mail::fake();
        config(['services.payments.seat_hold_hours' => 0]);

        $course = $this->course(['capacity' => 1]);
        $payment = $this->requestPlace($this->student(), $course);

        // 0 means no hold at all, so the place is never kept for this request
        $this->assertNull($payment->hold_expires_at);
        $this->assertFalse($payment->holdIsActive());
        $this->assertSame(0, $course->fresh()->heldPlaceCount());
    }

    public function test_the_amount_comes_from_the_course_and_never_from_the_request(): void
    {
        Mail::fake();

        $course = $this->course(['price' => 2400]);
        $student = $this->student();

        // a hand-made post that tries to say what the place costs
        $this->actingAs($student, 'student')
            ->post(route('student.enrollments.request', $course->id), [
                'amount' => 1,
                'amount_cents' => 1,
                'price' => 1,
            ])
            ->assertSessionHasNoErrors();

        $payment = Payment::firstOrFail();

        $this->assertSame(240000, $payment->amount);
    }

    public function test_the_student_copy_carries_a_signed_pay_link(): void
    {
        // Mail is not faked here: the copy is rendered the way it is sent, so
        // what is checked is the mail a student would open.
        $course = $this->course(['name' => 'Laravel From Scratch', 'price' => 1500]);
        $student = $this->student();
        $payment = $this->requestPlace($student, $course);

        $body = (new EnrollmentSubmitted($student, $course, $payment))->render();

        $this->assertStringContainsString('1,500.00 EGP', $body);
        $this->assertStringContainsString(e($payment->payUrl()), $body);

        // the link is signed and dated, so it cannot be guessed from the id and
        // it does not work for ever
        $this->assertStringContainsString('signature=', $payment->payUrl());
        $this->assertStringContainsString('expires=', $payment->payUrl());
    }

    public function test_every_admin_copy_says_the_request_is_unpaid(): void
    {
        Admin::factory()->create(['email' => 'first-admin@learningacademy.test']);

        $course = $this->course();
        $student = $this->student();
        $payment = $this->requestPlace($student, $course);

        $body = (new EnrollmentRequested($student, $course))->toMail($student)->render();

        $this->assertStringContainsString('Payment: Unpaid', $body);
        $this->assertStringContainsString('1,500.00 EGP', $body);
    }

    public function test_the_pay_link_is_the_one_that_was_stored_with_the_payment(): void
    {
        Mail::fake();
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-13 09:00:00'));

        $payment = $this->requestPlace($this->student(), $this->course());

        $this->assertSame(72, (int) round(now()->diffInHours($payment->pay_link_expires_at)));
        $this->assertStringStartsWith(route('payments.show', ['payment' => $payment->id]), $payment->payUrl());
        $this->assertSame(
            URL::temporarySignedRoute('payments.show', $payment->pay_link_expires_at, ['payment' => $payment->id]),
            $payment->payUrl()
        );
    }

    public function test_a_request_on_a_full_course_is_taken_but_holds_no_place(): void
    {
        Mail::fake();

        $course = $this->course(['capacity' => 1]);

        $this->requestPlace($this->student('First Student', 'first@example.com'), $course);
        $second = $this->requestPlace($this->student('Second Student', 'second@example.com'), $course);

        // the queue still takes the request, as it always did, but the place it
        // would hold is already someone else's
        $this->assertSame('pending', $this->requestStatus($second->student, $course));
        $this->assertNull($second->hold_expires_at);
        $this->assertSame(1, $course->fresh()->heldPlaceCount());
    }
}
