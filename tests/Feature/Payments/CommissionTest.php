<?php

namespace Tests\Feature\Payments;

use App\Models\Category;
use App\Models\Course;
use App\Models\Coupon;
use App\Models\Payment;
use App\Models\Student;
use App\Support\CouponAllocation;
use App\Support\CourseFee;
use App\Support\Money;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Payments\PaymentScenario;

/**
 * The academy's share of a place, and the range a price may fall in.
 *
 * The trainer sets the price, the academy adds its share on top, and the student
 * is told one figure. The split is written on the payment row when the request is
 * made, so a rate changed next month cannot rewrite an amount that was already
 * quoted, charged, refunded or invoiced.
 *
 * A coupon comes out of the academy's share: the trainer's price stays whole and
 * the academy carries the difference, even when the difference is more than the
 * commission.
 */
class CommissionTest extends PaymentScenario
{
    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    private function category(float $rate, ?int $min = null, ?int $max = null): Category
    {
        return Category::create([
            'name' => 'Development',
            'commission_rate' => $rate,
            'min_price' => $min,
            'max_price' => $max,
        ]);
    }

    private function courseIn(Category $category, int $price = 1500): Course
    {
        return $this->course(['price' => $price, 'category_id' => $category->id]);
    }

    public function test_the_student_pays_the_trainers_price_plus_the_academys_share(): void
    {
        $category = $this->category(15);
        $course = $this->courseIn($category, 1500);

        $this->assertSame(150000, CourseFee::trainerPrice($course));
        $this->assertSame(22500, CourseFee::commission($course));
        $this->assertSame(172500, CourseFee::full($course));

        $payment = $this->requestPlace($this->student(), $course);

        $this->assertSame(172500, (int) $payment->amount);
        $this->assertSame(150000, (int) $payment->trainer_amount);
        $this->assertSame(15.0, (float) $payment->commission_rate);
        $this->assertSame(22500, (int) $payment->commission_amount);
    }

    public function test_the_student_is_told_one_total_and_never_the_split(): void
    {
        $category = $this->category(15);
        $course = $this->courseIn($category, 1500);
        $payment = $this->requestPlace($this->student(), $course);

        // the course page and the pay page both print the total, and nothing of
        // the breakdown
        $this->get(route('front.show', [$course->category_id, $course->id]))
            ->assertOk()
            ->assertSee('1,725.00 EGP')
            ->assertDontSee('1,500.00 EGP');

        $this->get($this->payUrl($payment))
            ->assertOk()
            ->assertSee('1,725.00 EGP')
            ->assertDontSee('Commission')
            ->assertDontSee('trainer amount');
    }

    public function test_a_rate_changed_afterwards_does_not_move_a_quoted_amount(): void
    {
        $category = $this->category(15);
        $course = $this->courseIn($category, 1500);
        $payment = $this->requestPlace($this->student(), $course);

        // the academy raises its share the next day
        $category->forceFill(['commission_rate' => 30])->save();

        $payment->refresh();

        $this->assertSame(172500, (int) $payment->amount);
        $this->assertSame(15.0, (float) $payment->commission_rate);
        $this->assertSame(22500, (int) $payment->commission_amount);

        // and the next request is quoted at the new rate
        $later = $this->requestPlace($this->student('Omar Adel', 'omar@example.com'), $course);
        $this->assertSame(195000, (int) $later->amount);
        $this->assertSame(30.0, (float) $later->commission_rate);
    }

    public function test_the_coupon_allocation_in_force_is_the_one_the_academy_chose(): void
    {
        // One line in App\Support\CouponAllocation decides this. Until the
        // academy picks a policy, the default is that the academy carries it.
        $this->assertSame(CouponAllocation::ISSUER, CouponAllocation::policy());
    }

    public function test_a_coupon_comes_out_of_the_academys_share_and_leaves_the_trainer_whole(): void
    {
        $category = $this->category(15);
        $course = $this->courseIn($category, 1500);
        $payment = $this->requestPlace($this->student(), $course);

        Coupon::create([
            'code' => 'TENOFF',
            'type' => 'fixed',
            'value' => 100,
            'is_active' => true,
            'starts_at' => Carbon::now()->subDay(),
            'ends_at' => Carbon::now()->addMonth(),
        ]);

        $this->post($this->couponUrl($payment), ['code' => 'TENOFF'])->assertSessionHasNoErrors();

        $payment->refresh();

        $split = CourseFee::split(
            (int) $payment->trainer_amount,
            (int) $payment->commission_amount,
            $payment->couponDiscount(),
            (int) $payment->amount
        );

        // 1,500 + 225 - 100 off = 1,625 charged; the trainer keeps 1,500 and the
        // academy keeps 125 of its 225
        $this->assertSame(162500, $split['total']);
        $this->assertSame(150000, $split['trainer']);
        $this->assertSame(22500, $split['commission']);
        $this->assertSame(10000, $split['discount']);
        $this->assertSame(12500, $split['academy']);
    }

    public function test_a_discount_larger_than_the_commission_is_carried_by_the_academy(): void
    {
        // 300.00 off against a 225.00 share: the academy's figure goes negative
        // rather than being clamped, so nobody pays the trainer out of another
        // course's income without it being visible.
        $split = CourseFee::split(150000, 22500, 30000, 142500);

        $this->assertSame(150000, $split['trainer']);
        $this->assertSame(-7500, $split['academy']);
        $this->assertSame(142500, $split['total']);
    }

    public function test_a_code_that_covers_the_whole_fee_leaves_the_trainer_whole(): void
    {
        // A code worth the whole total cannot be used through the site on this
        // branch (the pay page refuses it), but the arithmetic has to be right
        // for the day it can: the trainer is paid for the place and the academy
        // carries the whole of it.
        $split = CourseFee::split(150000, 22500, 172500, 0);

        $this->assertSame(0, $split['total']);
        $this->assertSame(150000, $split['trainer']);
        $this->assertSame(-150000, $split['academy']);
    }

    public function test_the_other_two_allocations_are_ready_and_add_up(): void
    {
        // The academy has not chosen between the three yet, so all three are
        // proven here: whichever she picks is one line in CouponAllocation, and
        // no stored payment changes when it is switched.
        try {
            CouponAllocation::usePolicy(CouponAllocation::PRO_RATA);
            $proRata = CourseFee::split(150000, 22500, 10000, 162500);
            // 100.00 off across 1,725.00: the trainer gives up 86.96 and the
            // academy 13.04, in proportion to what each was going to be paid
            $this->assertSame(141304, $proRata['trainer']);
            $this->assertSame(21196, $proRata['academy']);
            $this->assertSame(162500, $proRata['trainer'] + $proRata['academy']);

            CouponAllocation::usePolicy(CouponAllocation::ACADEMY_CAPPED);
            $capped = CourseFee::split(150000, 22500, 30000, 142500);
            // the academy gives up its whole 225.00 and the trainer the other 75.00
            $this->assertSame(142500, $capped['trainer']);
            $this->assertSame(0, $capped['academy']);
            $this->assertSame(142500, $capped['trainer'] + $capped['academy']);
        } finally {
            CouponAllocation::usePolicy(null);
        }

        $this->assertSame(CouponAllocation::ISSUER, CouponAllocation::policy());
    }

    public function test_a_price_below_the_category_minimum_is_refused(): void
    {
        $category = $this->category(15, 500, 3000);
        $this->signInAsAdmin();

        $this->post(route('admin.courses.store'), $this->courseForm($category, 499))
            ->assertSessionHasErrors('price');

        $this->assertSame(0, Course::where('price', 499)->count());
    }

    public function test_a_price_above_the_category_maximum_is_refused(): void
    {
        $category = $this->category(15, 500, 3000);
        $this->signInAsAdmin();

        $this->post(route('admin.courses.store'), $this->courseForm($category, 3001))
            ->assertSessionHasErrors('price');
    }

    public function test_a_price_exactly_on_each_boundary_is_accepted(): void
    {
        $category = $this->category(15, 500, 3000);
        $this->signInAsAdmin();

        $this->post(route('admin.courses.store'), $this->courseForm($category, 500, 'On the floor'))
            ->assertSessionHasNoErrors();
        $this->post(route('admin.courses.store'), $this->courseForm($category, 3000, 'On the ceiling'))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Course::where('price', 500)->count());
        $this->assertSame(1, Course::where('price', 3000)->count());
    }

    public function test_the_refusal_names_the_range_in_both_languages(): void
    {
        $category = $this->category(15, 500, 3000);
        $this->signInAsAdmin();

        $response = $this->post(route('admin.courses.store'), $this->courseForm($category, 100));
        $response->assertSessionHasErrors('price');

        $this->assertStringContainsString(
            'between 500 EGP and 3,000 EGP',
            session('errors')->first('price')
        );

        app()->setLocale('ar');
        $this->assertStringContainsString(
            'بين 500 ج.م و3,000 ج.م',
            (new \App\Rules\PriceWithinCategoryRange($category->id))->message()
        );
    }

    public function test_the_admin_sees_the_split_on_the_students_row(): void
    {
        $category = $this->category(15);
        $course = $this->courseIn($category, 1500);
        $student = $this->student();
        $this->requestPlace($student, $course);

        $this->admin();

        $this->get(route('admin.students.showCourses', $student->id))
            ->assertOk()
            ->assertSee('Trainer 1,500.00 EGP')
            ->assertSee('academy 225.00 EGP');
    }

    public function test_the_commission_settings_are_saved_per_category(): void
    {
        $category = $this->category(0);
        $this->signInAsAdmin();

        $this->post(route('admin.settings.commission.update', $category->id), [
            'commission_rate' => 12.5,
            'min_price' => 400,
            'max_price' => 2500,
        ])->assertSessionHasNoErrors();

        $category->refresh();

        $this->assertSame(12.5, (float) $category->commission_rate);
        $this->assertSame(400, (int) $category->min_price);
        $this->assertSame(2500, (int) $category->max_price);

        // and a range the wrong way round is refused rather than saved
        $this->post(route('admin.settings.commission.update', $category->id), [
            'commission_rate' => 12.5,
            'min_price' => 3000,
            'max_price' => 400,
        ])->assertSessionHasErrors('max_price');

        $this->assertSame(400, (int) $category->fresh()->min_price);
    }

    public function test_the_settings_page_shows_the_rate_and_the_range(): void
    {
        $this->category(15, 500, 3000);
        $this->signInAsAdmin();

        $this->get(route('admin.settings.academy.edit'))
            ->assertOk()
            ->assertSee('Commission per category')
            ->assertSee('Lowest price');

        $this->withSession(['locale' => 'ar'])
            ->get(route('admin.settings.academy.edit'))
            ->assertOk()
            ->assertSee('العمولة لكل تصنيف');
    }

    /**
     * The course form as the dashboard posts it.
     */
    private function courseForm(Category $category, int $price, string $name = 'A Course'): array
    {
        return [
            'name' => $name,
            'price' => $price,
            'capacity' => 10,
            'small_desc' => 'A short description.',
            'desc' => 'A longer description of the course.',
            'category_id' => $category->id,
            'trainer_id' => \App\Models\Trainer::factory()->create()->id,
            'language' => array_key_first(Course::LANGUAGES),
            'img' => \Illuminate\Http\UploadedFile::fake()->image('course.png', 640, 480),
        ];
    }

    public function test_a_trainers_coupon_comes_off_that_trainers_share(): void
    {
        // 200.00 off a 1,500.00 trainer price: the trainer is paid 1,300.00 and
        // the academy keeps its 225.00 whole.
        $split = CourseFee::split(150000, 22500, 20000, 152500, 'trainer');

        $this->assertSame(130000, $split['trainer']);
        $this->assertSame(22500, $split['academy']);
        $this->assertSame(152500, $split['trainer'] + $split['academy']);
    }

    public function test_a_trainers_coupon_larger_than_their_share_floors_at_zero(): void
    {
        // 1,600.00 off a 1,500.00 trainer price: the trainer's share floors at
        // zero and the academy carries the rest. Never a negative payout.
        $split = CourseFee::split(150000, 22500, 160000, 12500, 'trainer');

        $this->assertSame(0, $split['trainer']);
        $this->assertSame(12500, $split['academy']);
    }

    public function test_an_academy_coupon_leaves_the_trainer_whole_under_the_issuer_rule(): void
    {
        $split = CourseFee::split(150000, 22500, 20000, 152500, 'academy');

        $this->assertSame(150000, $split['trainer']);
        $this->assertSame(2500, $split['academy']);
    }

    public function test_a_trainers_coupon_cannot_be_used_before_the_academy_approves_it(): void
    {
        $trainer = \App\Models\Trainer::factory()->create();
        $category = $this->category(15);
        $course = $this->course(['price' => 1500, 'category_id' => $category->id, 'trainer_id' => $trainer->id]);
        $payment = $this->requestPlace($this->student(), $course);

        Coupon::create([
            'code' => 'TRAINER10',
            'type' => 'fixed',
            'value' => 100,
            'is_active' => true,
            'starts_at' => Carbon::now()->subDay(),
            'ends_at' => Carbon::now()->addMonth(),
            'trainer_id' => $trainer->id,
            'approved_at' => null,
        ]);

        $this->post($this->couponUrl($payment), ['code' => 'TRAINER10'])
            ->assertSessionHasErrors('code');

        $this->assertNull($payment->fresh()->redemption);
    }

    public function test_a_trainers_coupon_cannot_be_used_on_another_trainers_course(): void
    {
        $owner = \App\Models\Trainer::factory()->create();
        $other = \App\Models\Trainer::factory()->create();
        $category = $this->category(15);
        $course = $this->course(['price' => 1500, 'category_id' => $category->id, 'trainer_id' => $other->id]);
        $payment = $this->requestPlace($this->student(), $course);

        Coupon::create([
            'code' => 'TRAINER10',
            'type' => 'fixed',
            'value' => 100,
            'is_active' => true,
            'starts_at' => Carbon::now()->subDay(),
            'ends_at' => Carbon::now()->addMonth(),
            'trainer_id' => $owner->id,
            'approved_at' => Carbon::now(),
        ]);

        $this->post($this->couponUrl($payment), ['code' => 'TRAINER10'])
            ->assertSessionHasErrors('code');

        $this->assertNull($payment->fresh()->redemption);
    }
}
