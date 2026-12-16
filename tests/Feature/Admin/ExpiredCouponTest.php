<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Course;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A coupon whose window has already closed is refused when it is saved.
 *
 * It used to be stored, listed as live and refused at every checkout, which
 * reads as a broken code rather than as a date typed wrong. The end date is a
 * whole day, so a code ending today is still a code that works today.
 */
class ExpiredCouponTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
        $this->signInAsAdmin();
    }

    private function payload(array $overrides = []): array
    {
        $course = Course::factory()->create(['category_id' => Category::factory()]);

        return array_merge([
            'code' => 'LAUNCH20',
            'type' => Coupon::TYPE_PERCENT,
            'value' => 20,
            'course_id' => $course->id,
            'is_active' => '1',
        ], $overrides);
    }

    public function test_a_window_that_closed_in_the_past_is_refused(): void
    {
        $this->from(route('admin.coupons.create'))
            ->post(route('admin.coupons.store'), $this->payload([
                'starts_at' => '2020-01-01',
                'expires_at' => '2020-12-31',
            ]))
            ->assertSessionHasErrors('expires_at');

        $this->assertSame(0, Coupon::count());
        $this->assertSame(
            __('admin.coupons.expiry_past'),
            session('errors')->first('expires_at')
        );
    }

    public function test_a_window_that_closes_today_is_still_a_code_that_works_today(): void
    {
        $this->post(route('admin.coupons.store'), $this->payload([
            'starts_at' => now()->toDateString(),
            'expires_at' => now()->toDateString(),
        ]))->assertSessionHasNoErrors();

        $this->assertSame(1, Coupon::count());
    }

    public function test_a_code_with_no_end_date_is_still_allowed(): void
    {
        $this->post(route('admin.coupons.store'), $this->payload([
            'starts_at' => now()->toDateString(),
        ]))->assertSessionHasNoErrors();

        $this->assertSame(1, Coupon::count());
        $this->assertNull(Coupon::firstOrFail()->expires_at);
    }
}
