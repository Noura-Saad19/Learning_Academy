<?php

namespace Tests\Feature\Admin;

use App\Models\Coupon;
use App\Models\Student;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Payments\PaymentScenario;

/**
 * Writing a coupon from the dashboard, and what happens to it afterwards.
 *
 * The form is the only way a code is created, so these tests post the form the
 * way an admin does and then look at the row it wrote - and, for the code that
 * matters most, at what a student sees on the pay page once it exists.
 */
class CouponAdminTest extends PaymentScenario
{
    public function test_an_admin_writes_a_code_and_a_student_can_use_it(): void
    {
        Mail::fake();

        $course = $this->course(['name' => 'Laravel From Scratch', 'price' => 1500]);
        $this->admin();

        $this->post(route('admin.coupons.store'), [
            'code' => ' launch20 ',
            'type' => Coupon::TYPE_PERCENT,
            'value' => 20,
            'course_id' => $course->id,
            'max_uses' => 10,
            'starts_at' => '2026-12-01',
            'expires_at' => '2026-12-31',
            'is_active' => '1',
        ])->assertRedirect(route('admin.coupons.index'))
            ->assertSessionHasNoErrors();

        $coupon = Coupon::firstOrFail();

        // The code is stored the way it will be typed.
        $this->assertSame('LAUNCH20', $coupon->code);
        $this->assertSame(20, $coupon->value);
        $this->assertSame($course->id, $coupon->course_id);
        $this->assertSame(10, $coupon->max_uses);
        $this->assertTrue($coupon->is_active);
        // The window is whole days: the code works from the first minute of the
        // first day to the last minute of the last one.
        $this->assertSame('2026-12-01 00:00:00', $coupon->starts_at->toDateTimeString());
        $this->assertSame('2026-12-31 23:59:59', $coupon->expires_at->toDateTimeString());

        // And the code the dashboard wrote is the code the pay page takes.
        $payment = $this->requestPlace($this->student(), $course);

        $this->post($this->couponUrl($payment), ['code' => 'launch20'])->assertSessionHasNoErrors();

        $this->assertSame(120000, (int) $payment->fresh()->amount);
    }

    public function test_the_form_accepts_a_code_that_covers_the_whole_fee(): void
    {
        Mail::fake();

        $course = $this->course(['name' => 'Laravel From Scratch', 'price' => 1500]);
        $this->admin();

        $this->post(route('admin.coupons.store'), [
            'code' => 'FREEPLACE',
            'type' => Coupon::TYPE_PERCENT,
            'value' => 100,
            'course_id' => $course->id,
            'is_active' => '1',
        ])->assertRedirect(route('admin.coupons.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame(100, Coupon::firstOrFail()->value);
    }

    public function test_the_form_refuses_a_code_it_could_not_use(): void
    {
        $this->admin();
        $url = route('admin.coupons.store');

        // A percentage cannot pass a hundred, which is the whole fee.
        $this->from($url)->post($url, ['code' => 'TOOMUCH', 'type' => Coupon::TYPE_PERCENT, 'value' => 101])
            ->assertSessionHasErrors('value');

        // A code is one word a student types.
        $this->from($url)->post($url, ['code' => 'LAUNCH 20%', 'type' => Coupon::TYPE_PERCENT, 'value' => 20])
            ->assertSessionHasErrors('code');

        // The window cannot end before it starts.
        $this->from($url)->post($url, [
            'code' => 'BACKWARDS',
            'type' => Coupon::TYPE_FIXED,
            'value' => 100,
            'starts_at' => '2026-12-31',
            'expires_at' => '2026-12-01',
        ])->assertSessionHasErrors('expires_at');

        $this->assertSame(0, Coupon::count());
    }

    public function test_one_code_cannot_be_written_twice(): void
    {
        $this->admin();
        $url = route('admin.coupons.store');

        $this->post($url, ['code' => 'LAUNCH20', 'type' => Coupon::TYPE_PERCENT, 'value' => 20])
            ->assertSessionHasNoErrors();

        // The same code in another case is the same code.
        $this->from($url)->post($url, ['code' => 'launch20', 'type' => Coupon::TYPE_PERCENT, 'value' => 10])
            ->assertSessionHasErrors('code');

        $this->assertSame(1, Coupon::count());
    }

    public function test_the_list_says_what_a_code_took_and_how_much_of_it_is_used(): void
    {
        Mail::fake();

        $course = $this->course(['name' => 'Laravel From Scratch', 'price' => 1500]);
        Coupon::create([
            'code' => 'LAUNCH20',
            'type' => Coupon::TYPE_PERCENT,
            'value' => 20,
            'max_uses' => 5,
            'is_active' => true,
        ]);

        $payment = $this->requestPlace($this->student(), $course);
        $this->post($this->couponUrl($payment), ['code' => 'LAUNCH20'])->assertSessionHasNoErrors();

        $this->admin();

        $this->get(route('admin.coupons.index'))
            ->assertOk()
            ->assertSee('LAUNCH20')
            ->assertSee('20%')
            ->assertSee('1 of 5')
            ->assertSee(__('admin.coupons.states.live'));
    }

    public function test_a_stopped_code_stops_working_on_the_pay_page(): void
    {
        Mail::fake();

        $coupon = Coupon::create([
            'code' => 'LAUNCH20',
            'type' => Coupon::TYPE_PERCENT,
            'value' => 20,
            'is_active' => true,
        ]);

        $payment = $this->requestPlace($this->student(), $this->course(['price' => 1500]));

        $this->admin();
        $this->post(route('admin.coupons.toggle', $coupon->id))->assertSessionHasNoErrors();

        $this->assertFalse($coupon->fresh()->is_active);

        $this->from($this->payUrl($payment))
            ->post($this->couponUrl($payment), ['code' => 'LAUNCH20'])
            ->assertSessionHasErrors(['code' => __('payments.coupon.errors.inactive')]);

        $this->assertSame(150000, (int) $payment->fresh()->amount);
    }

    public function test_a_used_code_is_stopped_rather_than_deleted(): void
    {
        Mail::fake();

        $coupon = Coupon::create([
            'code' => 'LAUNCH20',
            'type' => Coupon::TYPE_PERCENT,
            'value' => 20,
            'is_active' => true,
        ]);

        $payment = $this->requestPlace($this->student(), $this->course(['price' => 1500]));
        $this->post($this->couponUrl($payment), ['code' => 'LAUNCH20'])->assertSessionHasNoErrors();

        $this->admin();

        $this->from(route('admin.coupons.index'))
            ->post(route('admin.coupons.delete', $coupon->id))
            ->assertSessionHasErrors('coupon');

        $this->assertNotNull($coupon->fresh());
    }

    public function test_a_code_nobody_used_can_be_deleted(): void
    {
        $coupon = Coupon::create([
            'code' => 'TYPO',
            'type' => Coupon::TYPE_FIXED,
            'value' => 100,
            'is_active' => true,
        ]);

        $this->admin();

        $this->post(route('admin.coupons.delete', $coupon->id))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertNull(Coupon::find($coupon->id));
    }

    public function test_a_student_cannot_reach_the_coupon_pages(): void
    {
        $coupon = Coupon::create([
            'code' => 'LAUNCH20',
            'type' => Coupon::TYPE_PERCENT,
            'value' => 20,
            'is_active' => true,
        ]);

        $this->actingAs(Student::factory()->create(), 'student');

        $this->get(route('admin.coupons.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.coupons.create'))->assertRedirect(route('admin.login'));
        $this->post(route('admin.coupons.store'), ['code' => 'SNEAKY', 'type' => Coupon::TYPE_PERCENT, 'value' => 5])
            ->assertRedirect(route('admin.login'));
        $this->post(route('admin.coupons.delete', $coupon->id))->assertRedirect(route('admin.login'));

        $this->assertNull(Coupon::where('code', 'SNEAKY')->first());
        $this->assertNotNull(Coupon::find($coupon->id));
    }

    /**
     * The coupon list keeps its own order - the newest code first - until the
     * address names a column, and then that column decides.
     */
    public function test_the_coupon_list_can_be_ordered_by_a_column(): void
    {
        Mail::fake();

        $this->admin();

        Coupon::create(['code' => 'ZEBRA10', 'type' => Coupon::TYPE_PERCENT, 'value' => 10, 'is_active' => true]);
        Coupon::create(['code' => 'ALPHA20', 'type' => Coupon::TYPE_PERCENT, 'value' => 20, 'is_active' => true]);

        $own = $this->get(route('admin.coupons.index'))->assertOk()->getContent();
        $this->assertLessThan(mb_strpos($own, 'ZEBRA10'), mb_strpos($own, 'ALPHA20'), 'the list is newest first');

        $ascending = $this->get(route('admin.coupons.index', ['sort' => 'code']))->assertOk()->getContent();
        $this->assertLessThan(mb_strpos($ascending, 'ZEBRA10'), mb_strpos($ascending, 'ALPHA20'));
        $this->assertStringContainsString('aria-sort="ascending"', $ascending);

        $descending = $this->get(route('admin.coupons.index', ['sort' => 'code', 'dir' => 'desc']))->assertOk()->getContent();
        $this->assertLessThan(mb_strpos($descending, 'ALPHA20'), mb_strpos($descending, 'ZEBRA10'));

        // The order travels with the search.
        $filtered = $this->get(route('admin.coupons.index', ['sort' => 'code', 'dir' => 'desc', 'q' => 'A']))->assertOk()->getContent();
        $this->assertStringContainsString('name="sort" value="code"', $filtered);
        $this->assertStringContainsString('name="dir" value="desc"', $filtered);
    }

    public function test_the_state_column_is_not_offered_for_sorting(): void
    {
        Mail::fake();

        $this->admin();
        Coupon::create(['code' => 'LIVE10', 'type' => Coupon::TYPE_PERCENT, 'value' => 10, 'is_active' => true]);

        $page = $this->get(route('admin.coupons.index', ['sort' => 'state']))->assertOk();

        // A label worked out from the window and the switch has no order to give.
        $page->assertDontSee('aria-sort="ascending"', false);
    }
}
