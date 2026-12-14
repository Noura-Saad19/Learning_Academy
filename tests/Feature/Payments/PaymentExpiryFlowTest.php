<?php

namespace Tests\Feature\Payments;

use App\Models\Payment;
use App\Models\PaymentLinkEvent;
use App\Models\Student;
use App\Notifications\EnrolmentClosedByExpiry;
use App\Services\Payments\ReleaseExpiredHolds;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

/**
 * A link that ran out, and the place that went with it.
 *
 * The flow this pins: the hold expires, the request is closed with a reason and
 * the student is told once, so they can ask again. Asking again brings the same
 * row back with a fresh link, at the amount they were quoted. The site allows a
 * fixed number of these, and then the academy decides.
 */
class PaymentExpiryFlowTest extends PaymentScenario
{
    private function expire(Payment $payment): void
    {
        $payment->forceFill(['hold_expires_at' => Carbon::now()->subMinute()])->save();

        app(ReleaseExpiredHolds::class)->handle();
    }

    private function row(Student $student, int $courseId)
    {
        return DB::table('course_student')
            ->where('student_id', $student->id)
            ->where('course_id', $courseId)
            ->first();
    }

    public function test_a_hold_that_runs_out_closes_the_request_and_tells_the_student_once(): void
    {
        Mail::fake();
        Notification::fake();

        $course = $this->course(['price' => 1500, 'capacity' => 1]);
        $student = $this->student();
        $payment = $this->requestPlace($student, $course);

        $this->expire($payment);

        $row = $this->row($student, $course->id);

        // closed, with the reason written on the row
        $this->assertSame('reject', $row->status);
        $this->assertNotNull($row->expired_at);
        $this->assertSame(__('messages.enrollments.expired_reason'), $row->rejection_reason_en);

        // the money row says the link is dead, and the ledger says why
        $this->assertNotNull($payment->fresh()->expired_at);
        $this->assertSame(1, PaymentLinkEvent::where('kind', PaymentLinkEvent::EXPIRED)->count());

        Notification::assertSentTo($student, EnrolmentClosedByExpiry::class, 1);

        // a second sweep tells nobody twice
        app(ReleaseExpiredHolds::class)->handle();
        Notification::assertSentTo($student, EnrolmentClosedByExpiry::class, 1);
        $this->assertSame(1, PaymentLinkEvent::where('kind', PaymentLinkEvent::EXPIRED)->count());
    }

    public function test_asking_again_brings_the_same_row_back_with_a_fresh_link(): void
    {
        Mail::fake();

        $course = $this->course(['price' => 1500, 'capacity' => 1]);
        $student = $this->student();
        $payment = $this->requestPlace($student, $course);

        $first = $this->row($student, $course->id);
        $askedAt = $first->created_at;

        $this->expire($payment);

        $this->actingAs($student, 'student')
            ->post(route('student.enrollments.request', $course->id))
            ->assertSessionHasNoErrors();

        $again = $this->row($student, $course->id);

        // the same row, with the date they first asked still on it
        $this->assertSame((int) $first->id, (int) $again->id);
        $this->assertSame($askedAt, $again->created_at);
        $this->assertSame('pending', $again->status);
        $this->assertNull($again->expired_at);
        $this->assertNull($again->rejection_reason_en);

        // one payment row, a live link on it, and the same amount
        $this->assertSame(1, Payment::where('course_student_id', $again->id)->count());

        $live = $payment->fresh();
        $this->assertNull($live->expired_at);
        $this->assertTrue($live->pay_link_expires_at->isFuture());
        $this->assertSame(150000, (int) $live->amount);
    }

    public function test_the_fourth_expiry_is_refused_with_the_sentence(): void
    {
        Mail::fake();

        $course = $this->course(['price' => 1500, 'capacity' => 1]);
        $student = $this->student();
        $payment = $this->requestPlace($student, $course);

        // three expiries already on record for this student on this course
        for ($i = 0; $i < 3; $i++) {
            PaymentLinkEvent::record(PaymentLinkEvent::EXPIRED, $payment);
        }

        $this->expire($payment);

        $this->actingAs($student, 'student')
            ->from(route('front.show', [$course->category_id, $course->id]))
            ->post(route('student.enrollments.request', $course->id))
            ->assertSessionHasErrors(['enrollment' => __('messages.enrollments.links_used_up', ['count' => 3])]);

        // still closed, and no fresh link was written
        $row = $this->row($student, $course->id);
        $this->assertSame('reject', $row->status);
        $this->assertNotNull($payment->fresh()->expired_at);
    }

    public function test_the_admin_link_works_at_the_cap(): void
    {
        Mail::fake();

        $course = $this->course(['price' => 1500, 'capacity' => 1]);
        $student = $this->student();
        $payment = $this->requestPlace($student, $course);

        // the site's three links are gone and the last one closed the request
        for ($i = 0; $i < 2; $i++) {
            PaymentLinkEvent::record(PaymentLinkEvent::EXPIRED, $payment);
        }

        $this->expire($payment);

        // the site refuses the student's own ask
        $this->actingAs($student, 'student')
            ->from(route('front.show', [$course->category_id, $course->id]))
            ->post(route('student.enrollments.request', $course->id))
            ->assertSessionHasErrors('enrollment');

        // a person deciding is not the site deciding
        $this->admin();

        $this->post(route('admin.students.issueLink', [$student->id, $course->id]))
            ->assertSessionHas('status', __('admin.flash.students.link_issued'));

        $row = $this->row($student, $course->id);
        $this->assertSame('pending', $row->status);
        $this->assertNull($row->expired_at);

        $live = $payment->fresh();
        $this->assertNull($live->expired_at);
        $this->assertTrue($live->pay_link_expires_at->isFuture());
        $this->assertSame(150000, (int) $live->amount);

        // and the record says a person sent it, not that the site closed one
        $this->assertSame(1, PaymentLinkEvent::where('kind', PaymentLinkEvent::ISSUED)->count());
        $this->assertSame(3, PaymentLinkEvent::where('kind', PaymentLinkEvent::EXPIRED)->count());
    }

    public function test_the_override_allows_one_more_and_the_count_stays_honest(): void
    {
        Mail::fake();

        $course = $this->course(['price' => 1500, 'capacity' => 1]);
        $student = $this->student();
        $payment = $this->requestPlace($student, $course);

        for ($i = 0; $i < 2; $i++) {
            PaymentLinkEvent::record(PaymentLinkEvent::EXPIRED, $payment);
        }

        $this->expire($payment);

        // at the cap: the student cannot bring it back themselves
        $this->actingAs($student, 'student')
            ->from(route('front.show', [$course->category_id, $course->id]))
            ->post(route('student.enrollments.request', $course->id))
            ->assertSessionHasErrors('enrollment');

        $this->admin();

        $this->post(route('admin.students.grantExpiry', [$student->id, $course->id]))
            ->assertSessionHas('status', __('admin.flash.students.grant_granted'));

        // the count of what the site did is untouched by the grant
        $this->assertSame(3, PaymentLinkEvent::where('kind', PaymentLinkEvent::EXPIRED)->count());
        $this->assertSame(1, PaymentLinkEvent::where('kind', PaymentLinkEvent::GRANTED)->count());

        // and now one more link is allowed
        $this->actingAs($student, 'student')
            ->post(route('student.enrollments.request', $course->id))
            ->assertSessionHasNoErrors();

        $row = $this->row($student, $course->id);
        $this->assertSame('pending', $row->status);
        $this->assertTrue($payment->fresh()->pay_link_expires_at->isFuture());
    }

    public function test_a_returning_request_is_charged_the_price_the_course_costs_now(): void
    {
        Mail::fake();

        $course = $this->course(['price' => 1500, 'capacity' => 1]);
        $student = $this->student();
        $payment = $this->requestPlace($student, $course);

        $this->expire($payment);

        // the academy raises the price while the request is closed
        $course->forceFill(['price' => 2000])->save();

        $this->actingAs($student, 'student')
            ->post(route('student.enrollments.request', $course->id))
            ->assertSessionHasNoErrors();

        $live = $payment->fresh();

        // nothing was paid, so the place costs what it costs today
        $this->assertSame(200000, (int) $live->amount);

        // and the page asks for that figure, with no second amount on it
        $this->get($this->payUrl($live))
            ->assertOk()
            ->assertSee('2,000.00 EGP')
            ->assertDontSee('1,500.00 EGP');
    }

    public function test_a_price_that_falls_is_charged_at_the_lower_figure_too(): void
    {
        Mail::fake();

        $course = $this->course(['price' => 1500, 'capacity' => 1]);
        $student = $this->student();
        $payment = $this->requestPlace($student, $course);

        $this->expire($payment);

        $course->forceFill(['price' => 1200])->save();

        $this->actingAs($student, 'student')
            ->post(route('student.enrollments.request', $course->id))
            ->assertSessionHasNoErrors();

        $this->assertSame(120000, (int) $payment->fresh()->amount);
    }

    public function test_money_already_taken_keeps_the_amount_it_was_paid_at(): void
    {
        Mail::fake();

        $course = $this->course(['price' => 1500, 'capacity' => 1]);
        $student = $this->student();
        $payment = $this->requestPlace($student, $course);

        $this->post($this->simulateUrl($payment))->assertRedirect();
        $this->assertSame(Payment::PAID, $payment->fresh()->status);

        // the price moves after the money came in
        $course->forceFill(['price' => 2000])->save();

        // the pay page is opened again, and the row is asked to refresh: a
        // payment that has been paid is not a quote and never moves
        $this->get($this->payUrl($payment))->assertOk();
        app(\App\Services\Payments\RecordPayment::class)->refreshAmount($payment->fresh(), $course);

        $this->assertSame(150000, (int) $payment->fresh()->amount);
    }
}
