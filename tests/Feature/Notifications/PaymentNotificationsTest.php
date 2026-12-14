<?php

namespace Tests\Feature\Notifications;

use App\Models\Payment;
use App\Notifications\PaymentFailed;
use App\Notifications\PaymentLinkExpired;
use App\Notifications\PaymentReceived;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Payments\PaymentScenario;

/**
 * What the money tells the two people it concerns.
 *
 * The student hears that their payment went through, that it did not, or that
 * the link they were emailed has run out; the admins hear that a payment came
 * in, because they are the ones who answer the request the fee belongs to.
 *
 * Every assertion here reads the rows that were written. The queue runs inside
 * the request in this suite, so a dispatched notice has been written by the time
 * the response comes back - which is also what makes a repeated callback
 * provable: a second row would be there.
 */
class PaymentNotificationsTest extends PaymentScenario
{
    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    public function test_a_settled_payment_tells_the_student_and_every_admin(): void
    {
        $first = $this->admin();
        Auth::forgetGuards();
        $second = $this->admin();
        Auth::forgetGuards();

        $student = $this->student();
        $payment = $this->requestPlace($student, $this->course());

        $this->post($this->simulateUrl($payment))->assertRedirect();

        $studentRows = $student->notifications()->where('type', PaymentReceived::class)->get();
        $this->assertCount(1, $studentRows);
        $this->assertSame('payment_received', $studentRows->first()->data['kind']);
        $this->assertStringContainsString('Laravel From Scratch', $studentRows->first()->data['title']);
        $this->assertStringContainsString('1,500.00 EGP', $studentRows->first()->data['body']);
        $this->assertSame(route('student.enrollments'), $studentRows->first()->data['url']);

        foreach ([$first, $second] as $admin) {
            $adminRows = $admin->notifications()->where('type', PaymentReceived::class)->get();
            $this->assertCount(1, $adminRows);
            $this->assertStringContainsString('Mona Ibrahim', $adminRows->first()->data['body']);
            $this->assertStringContainsString('1,500.00 EGP', $adminRows->first()->data['body']);
            // The admin answers the request, so that is where the notice leads.
            $this->assertSame(route('admin.requests.index'), $adminRows->first()->data['url']);
        }
    }

    public function test_a_repeated_webhook_does_not_tell_anyone_twice(): void
    {
        $admin = $this->admin();
        Auth::forgetGuards();

        $student = $this->student();
        $payment = $this->requestPlace($student, $this->course());
        $payment->forceFill(['gateway_order_id' => '555'])->save();

        $transaction = $this->transaction();
        $hmac = $this->signature($transaction);

        // The gateway retrying, and a second delivery of the same transaction.
        $this->sendCallback($transaction, $hmac)->assertOk();
        $this->sendCallback($transaction, $hmac)->assertOk();
        $this->sendCallback($transaction, $hmac)->assertOk();

        $this->assertSame(Payment::PAID, $payment->fresh()->status);
        $this->assertSame(1, $student->notifications()->where('type', PaymentReceived::class)->count());
        $this->assertSame(1, $admin->notifications()->where('type', PaymentReceived::class)->count());
    }

    public function test_a_failed_payment_tells_the_student_and_no_admin(): void
    {
        $admin = $this->admin();
        Auth::forgetGuards();

        $student = $this->student();
        $payment = $this->requestPlace($student, $this->course());
        $payment->forceFill(['gateway_order_id' => '555'])->save();

        $transaction = $this->transaction(['success' => false]);

        $this->sendCallback($transaction, $this->signature($transaction))->assertOk();

        $this->assertSame(Payment::FAILED, $payment->fresh()->status);

        $rows = $student->notifications()->where('type', PaymentFailed::class)->get();
        $this->assertCount(1, $rows);
        $this->assertSame('payment_failed', $rows->first()->data['kind']);
        $this->assertStringContainsString('Laravel From Scratch', $rows->first()->data['title']);
        $this->assertSame(route('student.enrollments'), $rows->first()->data['url']);

        // The academy has lost nothing and the place is still there: no admin is
        // woken up by a card that was refused.
        $this->assertSame(0, $admin->notifications()->where('type', PaymentFailed::class)->count());
    }

    public function test_a_repeated_failed_callback_tells_the_student_once(): void
    {
        $student = $this->student();
        $payment = $this->requestPlace($student, $this->course());
        $payment->forceFill(['gateway_order_id' => '555'])->save();

        $transaction = $this->transaction(['success' => false]);
        $hmac = $this->signature($transaction);

        $this->sendCallback($transaction, $hmac)->assertOk();
        $this->sendCallback($transaction, $hmac)->assertOk();

        $this->assertSame(1, $student->notifications()->where('type', PaymentFailed::class)->count());
    }

    public function test_a_failed_attempt_after_the_money_arrived_changes_nothing_and_tells_nobody(): void
    {
        $student = $this->student();
        $payment = $this->requestPlace($student, $this->course());
        $payment->forceFill(['gateway_order_id' => '555'])->save();

        $success = $this->transaction();
        $this->sendCallback($success, $this->signature($success))->assertOk();

        $refused = $this->transaction(['success' => false]);
        $this->sendCallback($refused, $this->signature($refused))->assertOk();

        $this->assertSame(Payment::PAID, $payment->fresh()->status);
        $this->assertSame(0, $student->notifications()->where('type', PaymentFailed::class)->count());
        $this->assertSame(1, $student->notifications()->where('type', PaymentReceived::class)->count());
    }

    public function test_a_duplicate_success_callback_for_a_refunded_payment_changes_nothing(): void
    {
        $admin = $this->admin();
        Auth::forgetGuards();

        $student = $this->student();
        $payment = $this->requestPlace($student, $this->course());
        $payment->forceFill(['gateway_order_id' => '555'])->save();

        $success = $this->transaction();
        $this->sendCallback($success, $this->signature($success))->assertOk();

        // The academy gives the money back, then the same success callback is
        // delivered again - Paymob retries anything it was not answered for.
        $refund = $this->transaction(['is_refunded' => true]);
        $this->sendCallback($refund, $this->signature($refund))->assertOk();
        $this->assertSame(Payment::REFUNDED, $payment->fresh()->status);

        $this->sendCallback($success, $this->signature($success))->assertOk();

        // A settled payment is not taken again, so there is nothing new to tell
        // anybody: the money was refunded and it still is.
        $this->assertSame(Payment::REFUNDED, $payment->fresh()->status);
        $this->assertSame(1, $student->notifications()->where('type', PaymentReceived::class)->count());
        $this->assertSame(1, $admin->notifications()->where('type', PaymentReceived::class)->count());
    }

    public function test_an_expired_pay_link_tells_the_student_once(): void
    {
        $student = $this->student();
        $payment = $this->requestPlace($student, $this->course());

        // The link was given 72 hours.
        $this->travel(73)->hours();

        $this->artisan('payments:expire-links')->assertExitCode(0);

        $rows = $student->notifications()->where('type', PaymentLinkExpired::class)->get();
        $this->assertCount(1, $rows);
        $this->assertSame('payment_link_expired', $rows->first()->data['kind']);
        $this->assertStringContainsString('Laravel From Scratch', $rows->first()->data['title']);
        $this->assertSame(route('student.enrollments'), $rows->first()->data['url']);
        $this->assertNotNull($payment->fresh()->link_expiry_notice_sent_at);

        // The command runs every five minutes, so the next run must not repeat
        // itself.
        $this->travel(5)->minutes();
        $this->artisan('payments:expire-links')->assertExitCode(0);

        $this->assertSame(1, $student->notifications()->where('type', PaymentLinkExpired::class)->count());
    }

    public function test_a_link_that_has_not_expired_yet_tells_nobody(): void
    {
        $student = $this->student();
        $this->requestPlace($student, $this->course());

        $this->artisan('payments:expire-links')->assertExitCode(0);

        $this->assertSame(0, $student->notifications()->count());
    }

    public function test_a_paid_payment_is_never_told_its_link_expired(): void
    {
        $student = $this->student();
        $payment = $this->requestPlace($student, $this->course());

        $this->post($this->simulateUrl($payment))->assertRedirect();

        $this->travel(73)->hours();
        $this->artisan('payments:expire-links')->assertExitCode(0);

        $this->assertSame(0, $student->notifications()->where('type', PaymentLinkExpired::class)->count());
    }

    public function test_the_students_bell_counts_the_payment_that_settled(): void
    {
        $student = $this->student();
        $payment = $this->requestPlace($student, $this->course());

        $before = $this->actingAs($student, 'student')->get(route('student.enrollments'))->assertOk()->getContent();
        $this->assertStringNotContainsString('notification-bell__count', $before);

        $this->post($this->simulateUrl($payment))->assertRedirect();

        Auth::forgetGuards();

        $after = $this->actingAs($student, 'student')->get(route('student.enrollments'))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/notification-bell__count[^>]*>1</', $after);
    }

    public function test_the_notice_is_written_in_the_language_the_student_chose(): void
    {
        $student = $this->student();
        $student->forceFill(['locale' => 'ar'])->save();

        $payment = $this->requestPlace($student->fresh(), $this->course());

        $this->post($this->simulateUrl($payment))->assertRedirect();

        $row = $student->notifications()->where('type', PaymentReceived::class)->first();

        $this->assertSame(
            __('notifications.payment_received.student_title', ['course' => 'Laravel From Scratch'], 'ar'),
            $row->data['title']
        );
    }

    public function test_the_row_is_written_before_the_mail_on_every_payment_notice(): void
    {
        $student = $this->student();
        $payment = $this->requestPlace($student, $this->course());

        foreach ([
            new PaymentReceived($payment),
            new PaymentFailed($payment),
            new PaymentLinkExpired($payment),
        ] as $notification) {
            $this->assertSame(['database', 'mail'], $notification->via($student));
        }
    }
}
