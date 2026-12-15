<?php

namespace Tests\Feature\Admin;

use App\Models\Coupon;
use App\Models\Course;
use App\Models\Trainer;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Payments\PaymentScenario;

/**
 * The academy's answer to a trainer's code.
 *
 * A trainer's coupon spends the academy's money on the trainer's terms, so it
 * does nothing until an admin approves it, and it works only on that trainer's
 * courses. A refusal carries a reason the trainer reads on their own list; an
 * approved code is not refused afterwards - it is stopped.
 */
class TrainerCouponApprovalTest extends PaymentScenario
{
    public function test_a_trainers_code_does_nothing_until_the_academy_approves_it(): void
    {
        Mail::fake();

        $course = $this->course(['name' => 'Laravel From Scratch', 'price' => 1500]);
        $trainer = $course->trainer;
        $coupon = $this->trainerCoupon($trainer, $course, ['code' => 'TRAINER20', 'value' => 20]);

        $payment = $this->requestPlace($this->student(), $course);

        // Before the academy's answer the code is refused on the pay page and
        // the fee stays whole.
        $this->from($this->payUrl($payment))
            ->post($this->couponUrl($payment), ['code' => 'TRAINER20'])
            ->assertSessionHasErrors(['code' => __('payments.coupon.errors.not_approved')]);

        $this->assertSame(150000, (int) $payment->fresh()->amount);

        $this->admin();
        $this->post(route('admin.coupons.approve', $coupon->id))->assertRedirect()->assertSessionHasNoErrors();

        $coupon->refresh();
        $this->assertNotNull($coupon->approved_at);
        $this->assertNull($coupon->refusal_reason);
        $this->assertSame('approved', $coupon->approvalState());

        // And now it works, on that trainer's course.
        $this->post($this->couponUrl($payment), ['code' => 'TRAINER20'])->assertSessionHasNoErrors();

        $this->assertSame(120000, (int) $payment->fresh()->amount);
    }

    /**
     * The reason is asked for in the box the request queue already uses, not
     * in the row: the row carries two buttons, and the box names the coupon and
     * the trainer it is about. The row keeps its own field for the page without
     * JavaScript, out of sight once the box is there to ask.
     */
    public function test_the_pending_row_asks_for_the_reason_in_the_shared_box(): void
    {
        Mail::fake();

        $course = $this->course(['name' => 'Laravel From Scratch']);
        $coupon = $this->trainerCoupon($course->trainer, $course, ['code' => 'BOXED10', 'value' => 10]);

        $this->admin();

        $page = $this->get(route('admin.coupons.index'))->assertOk();

        $page->assertSee('id="reject-reason-modal"', false);
        $page->assertSee(__('admin.coupons.refuse_title'));
        $page->assertSee(__('admin.coupons.refuse_confirm'));
        $page->assertSee('data-reject-note-only', false);
        $page->assertSee('data-reject-summary="BOXED10 · '.$course->trainer->name.'"', false);

        // The row's own field is the one a page without JavaScript posts, and
        // it starts out of sight.
        $page->assertSee('name="reason"', false);
        $page->assertSee('data-reject-inline hidden', false);
    }

    public function test_a_refusal_needs_a_reason(): void
    {
        Mail::fake();

        $course = $this->course();
        $coupon = $this->trainerCoupon($course->trainer, $course);

        $this->admin();
        $this->from(route('admin.coupons.index'))
            ->post(route('admin.coupons.refuse', $coupon->id), ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $coupon->refresh();
        $this->assertNull($coupon->approved_at);
        $this->assertNull($coupon->refusal_reason, 'A refusal without a reason is not a refusal.');

        $this->post(route('admin.coupons.refuse', $coupon->id), [
            'reason' => 'The discount is larger than the academy share on this course.',
        ])->assertSessionHasNoErrors();

        $coupon->refresh();
        $this->assertNull($coupon->approved_at);
        $this->assertSame('The discount is larger than the academy share on this course.', $coupon->refusal_reason);
        $this->assertSame('refused', $coupon->approvalState());
    }

    public function test_the_trainer_reads_the_reason_on_their_own_list(): void
    {
        Mail::fake();

        $course = $this->course();
        $trainer = $course->trainer;
        $coupon = $this->trainerCoupon($trainer, $course);

        $this->admin();
        $this->post(route('admin.coupons.refuse', $coupon->id), [
            'reason' => 'Write it as a smaller percentage and send it again.',
        ])->assertSessionHasNoErrors();

        $trainer->email = 'trainer'.$trainer->id.'@example.test';
        $trainer->password = Hash::make(self::PASSWORD);
        $trainer->save();

        Auth::forgetGuards();
        $this->post('/trainer/login', ['email' => $trainer->email, 'password' => self::PASSWORD])->assertRedirect('/trainer');

        $this->get(route('trainer.coupons.index'))
            ->assertOk()
            ->assertSee($coupon->code)
            ->assertSee('Write it as a smaller percentage and send it again.')
            ->assertSee(__('trainer.coupons.states.refused'));
    }

    public function test_an_approved_code_is_stopped_rather_than_refused(): void
    {
        Mail::fake();

        $course = $this->course();
        $coupon = $this->trainerCoupon($course->trainer, $course);

        $this->admin();
        $this->post(route('admin.coupons.approve', $coupon->id))->assertSessionHasNoErrors();

        $this->from(route('admin.coupons.index'))
            ->post(route('admin.coupons.refuse', $coupon->id), ['reason' => 'Changed my mind.'])
            ->assertSessionHasErrors('coupon');

        $coupon->refresh();
        $this->assertNotNull($coupon->approved_at);
        $this->assertNull($coupon->refusal_reason);
    }

    public function test_the_academys_own_codes_are_not_approved_or_refused(): void
    {
        Mail::fake();

        $coupon = Coupon::create([
            'code' => 'ACADEMY10',
            'type' => Coupon::TYPE_PERCENT,
            'value' => 10,
            'is_active' => true,
        ]);

        $this->admin();
        $this->post(route('admin.coupons.approve', $coupon->id))->assertStatus(404);
        $this->post(route('admin.coupons.refuse', $coupon->id), ['reason' => 'No.'])->assertStatus(404);
    }

    /**
     * A code a trainer wrote: theirs, unapproved, and for one of their courses.
     */
    private function trainerCoupon(Trainer $trainer, Course $course, array $attributes = []): Coupon
    {
        return Coupon::create(array_merge([
            'code' => 'TRAINER10',
            'type' => Coupon::TYPE_PERCENT,
            'value' => 10,
            'course_id' => $course->id,
            'trainer_id' => $trainer->id,
            'is_active' => true,
            'approved_at' => null,
        ], $attributes));
    }
}
