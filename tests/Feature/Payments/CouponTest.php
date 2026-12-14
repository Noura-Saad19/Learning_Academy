<?php

namespace Tests\Feature\Payments;

use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

/**
 * A code on the page the student pays on.
 *
 * Every test here goes through the same door a student does: the signed link
 * they were sent, a POST with a code, and then the amount the pay page prints.
 * The point of each one is that a code changes what is charged - not what a
 * page says - so the assertions are on the payment row and on what the gateway
 * is asked for.
 */
class CouponTest extends PaymentScenario
{
    protected function coupon(array $attributes = []): Coupon
    {
        return Coupon::create(array_merge([
            'code' => 'LAUNCH20',
            'type' => Coupon::TYPE_PERCENT,
            'value' => 20,
            'is_active' => true,
        ], $attributes));
    }

    public function test_a_code_lowers_the_amount_and_the_gateway_is_asked_for_the_lower_one(): void
    {
        Mail::fake();

        $course = $this->course(['name' => 'Laravel From Scratch', 'price' => 1500]);
        $student = $this->student();
        $payment = $this->requestPlace($student, $course);

        $this->assertSame(150000, (int) $payment->amount);

        $this->coupon();

        $this->post($this->couponUrl($payment), ['code' => 'launch20'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $payment = $payment->fresh();

        // 20% of 1,500 is 300, so 1,200 is left, in piasters.
        $this->assertSame(120000, (int) $payment->amount);
        $this->assertSame('LAUNCH20', $payment->couponCode());
        $this->assertSame(30000, $payment->couponDiscount());
        $this->assertSame(150000, $payment->fullAmount());

        $this->get($this->payUrl($payment))
            ->assertOk()
            ->assertSee('1,200.00 EGP')
            ->assertSee('1,500.00 EGP')
            ->assertSee('300.00 EGP')
            ->assertSee('LAUNCH20');

        // The gateway is asked for what is on the payment, which is the whole
        // point: a code that only changed a label would take the full fee.
        Http::fake([
            'accept.paymob.com/*' => Http::response(['id' => 'int_1', 'client_secret' => 'csk'], 201),
        ]);

        $this->post($this->payPostUrl($payment))->assertRedirect();

        Http::assertSent(function ($request) {
            return $request->url() === 'https://accept.paymob.com/v1/intention/'
                && $request['amount'] === 120000
                && $request['items'][0]['amount'] === 120000;
        });
    }

    public function test_the_callback_for_the_old_amount_is_refused_once_a_code_is_on(): void
    {
        Mail::fake();

        $course = $this->course(['price' => 1500]);
        $payment = $this->requestPlace($this->student(), $course);
        $this->coupon();
        $this->post($this->couponUrl($payment), ['code' => 'LAUNCH20'])->assertRedirect();

        // A callback still carrying the fee before the code is not a payment of
        // this debt.
        $payment->forceFill(['gateway_order_id' => '555'])->save();
        $full = $this->transaction();

        $this->sendCallback($full, $this->signature($full))
            ->assertOk()
            ->assertSee('amount mismatch');

        $this->assertSame(Payment::UNPAID, $payment->fresh()->status);

        // The discounted amount settles it.
        $discounted = $this->transaction(['amount_cents' => 120000]);

        $this->sendCallback($discounted, $this->signature($discounted))
            ->assertOk()
            ->assertSee('ok');

        $this->assertSame(Payment::PAID, $payment->fresh()->status);
    }

    public function test_an_expired_code_is_refused_and_the_fee_stays_whole(): void
    {
        Mail::fake();

        $payment = $this->requestPlace($this->student(), $this->course(['price' => 1500]));
        $this->coupon(['expires_at' => now()->subDay()]);

        $this->from($this->payUrl($payment))
            ->post($this->couponUrl($payment), ['code' => 'LAUNCH20'])
            ->assertRedirect($this->payUrl($payment))
            ->assertSessionHasErrors(['code' => __('payments.coupon.errors.expired')]);

        $this->assertSame(150000, (int) $payment->fresh()->amount);
        $this->assertNull($payment->fresh()->couponCode());
    }

    public function test_a_code_that_has_not_started_is_refused(): void
    {
        Mail::fake();

        $payment = $this->requestPlace($this->student(), $this->course(['price' => 1500]));
        $this->coupon(['starts_at' => now()->addWeek()]);

        $this->from($this->payUrl($payment))
            ->post($this->couponUrl($payment), ['code' => 'LAUNCH20'])
            ->assertSessionHasErrors(['code' => __('payments.coupon.errors.not_started')]);

        $this->assertSame(150000, (int) $payment->fresh()->amount);
    }

    public function test_a_stopped_code_is_refused(): void
    {
        Mail::fake();

        $payment = $this->requestPlace($this->student(), $this->course(['price' => 1500]));
        $this->coupon(['is_active' => false]);

        $this->from($this->payUrl($payment))
            ->post($this->couponUrl($payment), ['code' => 'LAUNCH20'])
            ->assertSessionHasErrors(['code' => __('payments.coupon.errors.inactive')]);

        $this->assertSame(150000, (int) $payment->fresh()->amount);
    }

    public function test_an_unknown_code_is_refused(): void
    {
        Mail::fake();

        $payment = $this->requestPlace($this->student(), $this->course(['price' => 1500]));

        $this->from($this->payUrl($payment))
            ->post($this->couponUrl($payment), ['code' => 'NOPE'])
            ->assertSessionHasErrors(['code' => __('payments.coupon.errors.missing')]);

        $this->assertSame(150000, (int) $payment->fresh()->amount);
    }

    public function test_a_code_for_another_course_is_refused(): void
    {
        Mail::fake();

        $otherCourse = $this->course(['name' => 'Another Course', 'price' => 900]);
        $payment = $this->requestPlace($this->student(), $this->course(['name' => 'Laravel From Scratch', 'price' => 1500]));
        $this->coupon(['course_id' => $otherCourse->id]);

        $this->from($this->payUrl($payment))
            ->post($this->couponUrl($payment), ['code' => 'LAUNCH20'])
            ->assertSessionHasErrors(['code' => __('payments.coupon.errors.wrong_course')]);

        $this->assertSame(150000, (int) $payment->fresh()->amount);
    }

    public function test_a_code_that_has_run_out_is_refused(): void
    {
        Mail::fake();

        $coupon = $this->coupon(['max_uses' => 1]);

        // One student spends the only use.
        $first = $this->requestPlace($this->student('Mona Ibrahim', 'mona@example.com'), $this->course(['name' => 'First', 'price' => 1500]));
        $this->post($this->couponUrl($first), ['code' => 'LAUNCH20'])->assertSessionHasNoErrors();
        $this->assertSame(1, $coupon->fresh()->liveUses());

        // A second student is refused, and their fee stays whole.
        $second = $this->requestPlace($this->student('Omar Adel', 'omar@example.com'), $this->course(['name' => 'Second', 'price' => 1500]));

        $this->from($this->payUrl($second))
            ->post($this->couponUrl($second), ['code' => 'LAUNCH20'])
            ->assertSessionHasErrors(['code' => __('payments.coupon.errors.used_up')]);

        $this->assertSame(150000, (int) $second->fresh()->amount);
    }

    public function test_one_student_cannot_use_the_same_code_twice(): void
    {
        Mail::fake();

        $this->coupon();

        $student = $this->student();
        $first = $this->requestPlace($student, $this->course(['name' => 'First', 'price' => 1500]));
        $this->post($this->couponUrl($first), ['code' => 'LAUNCH20'])->assertSessionHasNoErrors();

        $second = $this->requestPlace($student, $this->course(['name' => 'Second', 'price' => 1500]));

        $this->from($this->payUrl($second))
            ->post($this->couponUrl($second), ['code' => 'LAUNCH20'])
            ->assertSessionHasErrors(['code' => __('payments.coupon.errors.already_used')]);

        $this->assertSame(150000, (int) $second->fresh()->amount);
    }

    public function test_two_codes_do_not_stack(): void
    {
        Mail::fake();

        $this->coupon();
        $this->coupon(['code' => 'EXTRA10', 'value' => 10]);

        $payment = $this->requestPlace($this->student(), $this->course(['price' => 1500]));

        $this->post($this->couponUrl($payment), ['code' => 'LAUNCH20'])->assertSessionHasNoErrors();
        $this->assertSame(120000, (int) $payment->fresh()->amount);

        $this->from($this->payUrl($payment))
            ->post($this->couponUrl($payment), ['code' => 'EXTRA10'])
            ->assertSessionHasErrors(['code' => __('payments.coupon.errors.stacked')]);

        // The first code is still the only one, and the amount did not move.
        $this->assertSame(120000, (int) $payment->fresh()->amount);
        $this->assertSame('LAUNCH20', $payment->fresh()->couponCode());
        $this->assertSame(1, $payment->fresh()->redemption()->count());
    }

    public function test_removing_the_code_puts_the_full_fee_back_and_frees_the_use(): void
    {
        Mail::fake();

        $coupon = $this->coupon(['max_uses' => 1]);
        $payment = $this->requestPlace($this->student(), $this->course(['price' => 1500]));

        $this->post($this->couponUrl($payment), ['code' => 'LAUNCH20'])->assertSessionHasNoErrors();
        $this->assertSame(1, $coupon->fresh()->liveUses());

        $this->from($this->payUrl($payment))
            ->post($this->couponRemoveUrl($payment))
            ->assertRedirect($this->payUrl($payment))
            ->assertSessionHasNoErrors();

        $this->assertSame(150000, (int) $payment->fresh()->amount);
        $this->assertNull($payment->fresh()->couponCode());
        $this->assertSame(0, $coupon->fresh()->liveUses());
    }

    public function test_a_code_that_covers_the_whole_fee_settles_the_payment_without_the_gateway(): void
    {
        Mail::fake();

        // 1,500 is the whole fee: nothing is left to charge, so the coupon is
        // the settlement and the gateway is never asked.
        $this->coupon(['type' => Coupon::TYPE_FIXED, 'value' => 1500]);

        $student = $this->student();
        $course = $this->course(['price' => 1500]);
        $payment = $this->requestPlace($student, $course);

        $this->from($this->payUrl($payment))
            ->post($this->couponUrl($payment), ['code' => 'LAUNCH20'])
            ->assertSessionHasNoErrors();

        $settled = $payment->fresh();

        $this->assertSame(Payment::PAID, $settled->status);
        $this->assertSame(0, (int) $settled->amount);
        $this->assertNotNull($settled->paid_at);
        // the row says where the settlement came from
        $this->assertSame('coupon:LAUNCH20', $settled->gateway_reference);
        // and the use is written against the fee it actually took off
        $this->assertSame(150000, (int) $settled->redemption->amount_off);

        // the code is the answer as well as the money: the student is on the
        // course now, and the row does not read as a request waiting for anybody
        $this->assertSame('approve', $this->requestStatus($student, $course));

        // and the page says it is settled rather than offering a card
        $this->get($this->payUrl($settled))->assertOk()->assertSee('This place is paid for');
    }

    public function test_a_coupon_covered_request_still_holds_its_place(): void
    {
        Mail::fake();

        $this->coupon(['type' => Coupon::TYPE_FIXED, 'value' => 1500]);

        $course = $this->course(['price' => 1500, 'capacity' => 1]);
        $covered = $this->student('Covered Student', 'covered@example.com');
        $second = $this->student('Second Student', 'second@example.com');

        $payment = $this->requestPlace($covered, $course);

        $this->from($this->payUrl($payment))
            ->post($this->couponUrl($payment), ['code' => 'LAUNCH20'])
            ->assertSessionHasNoErrors();

        $this->requestPlace($second, $course);

        // the place the coupon closed the money on is still the first student's
        $this->admin();
        $this->post(route('admin.students.approveCourses', [$second->id, $course->id]))
            ->assertSessionHas('status', fn ($message) => str_contains($message, 'is full'));

        $this->assertSame('pending', $this->requestStatus($second, $course));
        // the first student's place was taken by the code, not merely held
        $this->assertSame('approve', $this->requestStatus($covered, $course));
    }

    public function test_a_covering_code_enrols_at_once_and_takes_the_place(): void
    {
        Mail::fake();

        $this->coupon(['type' => Coupon::TYPE_FIXED, 'value' => 1500]);

        $course = $this->course(['price' => 1500, 'capacity' => 1]);
        $student = $this->student();
        $payment = $this->requestPlace($student, $course);

        $this->from($this->payUrl($payment))
            ->post($this->couponUrl($payment), ['code' => 'LAUNCH20'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', fn ($message) => str_contains($message, 'enrolled'));

        // the academy did not answer: the code did, and the row says so
        $this->assertSame('approve', $this->requestStatus($student, $course));
        $this->assertSame(1, $course->fresh()->approvedStudentCount());

        // nothing is left waiting for an admin anywhere
        $this->assertSame(0, DB::table('course_student')->where('course_id', $course->id)->where('status', 'pending')->count());

        // the money row is the coupon's, and the use is written against it
        $settled = $payment->fresh();
        $this->assertSame(Payment::PAID, $settled->status);
        $this->assertSame('coupon:LAUNCH20', $settled->gateway_reference);
        $this->assertSame(150000, (int) $settled->redemption->amount_off);
        $this->assertSame(1, CouponRedemption::count());
    }

    public function test_a_covering_code_on_a_full_course_puts_the_student_on_the_waiting_list(): void
    {
        Mail::fake();

        $this->coupon(['type' => Coupon::TYPE_FIXED, 'value' => 1500]);

        $course = $this->course(['price' => 1500, 'capacity' => 1]);
        $first = $this->student('First Student', 'first@example.com');
        $second = $this->student('Second Student', 'second@example.com');

        $this->requestPlace($first, $course);
        $this->admin();
        $this->post(route('admin.students.approveCourses', [$first->id, $course->id]))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, $course->fresh()->approvedStudentCount());

        $payment = $this->requestPlace($second, $course);

        $this->from($this->payUrl($payment))
            ->post($this->couponUrl($payment), ['code' => 'LAUNCH20'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', fn ($message) => str_contains($message, 'waiting list'));

        // the place is not conjured: the course still holds one student
        $this->assertSame(1, $course->fresh()->approvedStudentCount());
        $this->assertSame('approve', $this->requestStatus($first, $course));

        // and the second student waits where everybody else waits
        $this->assertDatabaseHas('course_waiting_list', [
            'course_id' => $course->id,
            'student_id' => $second->id,
            'status' => 'waiting',
            'source' => 'coupon',
        ]);

        // the request left the academy's queue, nothing was charged, and the
        // code was not spent
        $this->assertNull($this->requestStatus($second, $course));
        $this->assertSame(0, CouponRedemption::count());
        $this->assertNull(Payment::where('student_id', $second->id)->where('course_id', $course->id)->first());
    }

    public function test_a_covering_code_cannot_open_a_course_that_is_shut(): void
    {
        Mail::fake();

        $this->coupon(['type' => Coupon::TYPE_FIXED, 'value' => 1500]);

        // archived after the place was asked for
        $course = $this->course(['price' => 1500]);
        $student = $this->student();
        $payment = $this->requestPlace($student, $course);

        $course->archive();

        $this->from($this->payUrl($payment))
            ->post($this->couponUrl($payment), ['code' => 'LAUNCH20'])
            ->assertSessionHasErrors(['code' => __('payments.coupon.errors.course_closed')]);

        $this->assertSame('pending', $this->requestStatus($student, $course));
        $this->assertSame(Payment::UNPAID, $payment->fresh()->status);
        $this->assertSame(0, CouponRedemption::count());

        // and the same for a course still waiting for the academy
        $waitingCourse = $this->course(['price' => 1500]);
        $other = $this->student('Other Student', 'other@example.com');
        $otherPayment = $this->requestPlace($other, $waitingCourse);

        $waitingCourse->forceFill(['approved_at' => null])->save();

        $this->from($this->payUrl($otherPayment))
            ->post($this->couponUrl($otherPayment), ['code' => 'LAUNCH20'])
            ->assertSessionHasErrors(['code' => __('payments.coupon.errors.course_closed')]);

        $this->assertSame(Payment::UNPAID, $otherPayment->fresh()->status);
        $this->assertSame(0, CouponRedemption::count());
    }

    public function test_a_payment_that_is_already_paid_cannot_take_a_code(): void
    {
        Mail::fake();

        $this->coupon();
        $payment = $this->requestPlace($this->student(), $this->course(['price' => 1500]));
        $this->post($this->simulateUrl($payment))->assertRedirect();

        $this->from($this->payUrl($payment))
            ->post($this->couponUrl($payment), ['code' => 'LAUNCH20'])
            ->assertSessionHasErrors(['code' => __('payments.coupon.errors.settled')]);

        $this->assertSame(150000, (int) $payment->fresh()->amount);
    }

    public function test_the_coupon_links_have_to_be_signed(): void
    {
        Mail::fake();

        $this->coupon();
        $payment = $this->requestPlace($this->student(), $this->course(['price' => 1500]));

        $this->post(route('payments.coupon.apply', ['payment' => $payment->id]), ['code' => 'LAUNCH20'])
            ->assertStatus(403);

        $this->post(route('payments.coupon.remove', ['payment' => $payment->id]))
            ->assertStatus(403);

        $this->assertSame(150000, (int) $payment->fresh()->amount);
    }

    public function test_the_pay_page_offers_the_code_and_says_so_in_arabic(): void
    {
        Mail::fake();

        $this->coupon();
        $payment = $this->requestPlace($this->student(), $this->course(['price' => 1500]));

        // Before anything is applied, the page offers the field.
        $this->get($this->payUrl($payment))->assertOk()->assertSee(__('payments.coupon.label'));

        $this->withSession(['locale' => 'ar'])
            ->get($this->payUrl($payment))
            ->assertOk()
            ->assertSee('كود الخصم')
            ->assertSee('تطبيق');

        $this->withSession(['locale' => 'ar'])
            ->from($this->payUrl($payment))
            ->post($this->couponUrl($payment), ['code' => 'LAUNCH20'])
            ->assertSessionHasNoErrors();

        // And once it is on, the Arabic page says what it took off.
        $this->withSession(['locale' => 'ar'])
            ->get($this->payUrl($payment))
            ->assertOk()
            ->assertSee('LAUNCH20')
            ->assertSee('1,200.00 ج.م')
            ->assertSee('1,500.00 ج.م');
    }
}
