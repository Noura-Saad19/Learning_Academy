<?php

namespace Tests\Feature\Admin;

use App\Models\Coupon;
use App\Models\Student;
use App\Models\Trainer;
use App\Services\Payments\SettlePayment;
use App\Support\RevenueReport;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Payments\PaymentScenario;

/**
 * What the academy earned, over a period.
 *
 * The payments in these tests are written the way a student writes one - a
 * request, then the money settled through the service the webhook uses - so the
 * report is read against rows that came from the real flow, not from fixtures
 * shaped to fit it.
 */
class RevenueReportTest extends PaymentScenario
{
    private function settle(string $paidAt): SettlePayment
    {
        return app(SettlePayment::class);
    }

    public function test_the_report_adds_up_the_period_per_course_and_per_trainer(): void
    {
        Mail::fake();

        $hala = Trainer::factory()->create(['name' => 'Hala Fathy']);
        $sherif = Trainer::factory()->create(['name' => 'Sherif Kamal']);

        $laravel = $this->course(['name' => 'Laravel From Scratch', 'price' => 1500, 'trainer_id' => $hala->id]);
        $design = $this->course(['name' => 'Design Basics', 'price' => 900, 'trainer_id' => $sherif->id]);

        $settle = app(SettlePayment::class);

        $settle->markPaid(
            $this->requestPlace($this->student('Mona Ibrahim', 'mona@example.com'), $laravel),
            'tx-1',
            Carbon::parse('2026-12-05 10:00:00')
        );

        $settle->markPaid(
            $this->requestPlace($this->student('Omar Adel', 'omar@example.com'), $design),
            'tx-2',
            Carbon::parse('2026-12-06 10:00:00')
        );

        // Paid, but in another month: it belongs to that month, not this one.
        $settle->markPaid(
            $this->requestPlace($this->student('Salma Nabil', 'salma@example.com'), $laravel),
            'tx-3',
            Carbon::parse('2026-11-01 10:00:00')
        );

        $this->admin();

        $this->get(route('admin.revenue.index', ['from' => '2026-12-01', 'to' => '2026-12-31']))
            ->assertOk()
            ->assertSee('Laravel From Scratch')
            ->assertSee('Design Basics')
            ->assertSee('Hala Fathy')
            ->assertSee('Sherif Kamal')
            // 1,500 + 900 was collected in December
            ->assertSee('2,400.00 EGP')
            // the November payment is not in the course row either
            ->assertDontSee('3,000.00 EGP');
    }

    public function test_what_is_still_owed_is_kept_apart_from_what_ran_out(): void
    {
        Mail::fake();

        $course = $this->course(['price' => 1500]);

        // Waiting to be paid, link still working: money the academy is owed.
        $this->requestPlace($this->student('Mona Ibrahim', 'mona@example.com'), $course);

        // Its window closed: nobody is going to pay this without being asked
        // again, so it is not counted as owed.
        $lapsed = $this->requestPlace($this->student('Omar Adel', 'omar@example.com'), $course);
        $lapsed->forceFill(['expired_at' => now()->subDay()])->save();

        $report = RevenueReport::forRequest('2026-12-01', '2026-12-31');
        $totals = $report->totals();

        $this->assertSame(150000, $totals['outstanding']);
        $this->assertSame(1, $totals['outstanding_count']);
        $this->assertSame(150000, $totals['lapsed']);
        $this->assertSame(1, $totals['lapsed_count']);
        $this->assertSame(0, $totals['collected']);

        $this->admin();

        $this->get(route('admin.revenue.index', ['from' => '2026-12-01', 'to' => '2026-12-31']))
            ->assertOk()
            ->assertSee(__('admin.revenue.outstanding'))
            ->assertSee(__('admin.revenue.lapsed'));
    }

    public function test_a_refund_comes_off_the_same_period_it_was_paid_in(): void
    {
        Mail::fake();

        $payment = $this->requestPlace($this->student(), $this->course(['price' => 1500]));
        $settle = app(SettlePayment::class);

        $settle->markPaid($payment, 'tx-1', Carbon::parse('2026-12-05 10:00:00'));
        $settle->markRefunded($payment);

        $totals = RevenueReport::forRequest('2026-12-01', '2026-12-31')->totals();

        $this->assertSame(150000, $totals['collected']);
        $this->assertSame(150000, $totals['refunded']);
        $this->assertSame(0, $totals['net']);
    }

    public function test_it_counts_what_the_codes_gave_off(): void
    {
        Mail::fake();

        Coupon::create(['code' => 'LAUNCH20', 'type' => Coupon::TYPE_PERCENT, 'value' => 20, 'is_active' => true]);

        $payment = $this->requestPlace($this->student(), $this->course(['price' => 1500]));
        $this->post($this->couponUrl($payment), ['code' => 'LAUNCH20'])->assertSessionHasNoErrors();

        app(SettlePayment::class)->markPaid($payment, 'tx-1', Carbon::parse('2026-12-05 10:00:00'));

        $totals = RevenueReport::forRequest('2026-12-01', '2026-12-31')->totals();

        // 20% of 1,500 was given away, and 1,200 was collected.
        $this->assertSame(30000, $totals['discounts']);
        $this->assertSame(120000, $totals['collected']);
    }

    public function test_the_whole_of_the_last_day_counts(): void
    {
        Mail::fake();

        $payment = $this->requestPlace($this->student(), $this->course(['price' => 1500]));
        app(SettlePayment::class)->markPaid($payment, 'tx-1', Carbon::parse('2026-12-31 23:30:00'));

        $this->assertSame(150000, RevenueReport::forRequest('2026-12-01', '2026-12-31')->totals()['collected']);
    }

    public function test_a_date_that_is_not_a_date_does_not_break_the_page(): void
    {
        $this->admin();

        $this->get(route('admin.revenue.index', ['from' => 'yesterday', 'to' => '2026-13-45']))
            ->assertOk()
            ->assertSee(__('admin.revenue.title'));
    }

    public function test_a_coupon_that_covered_the_fee_is_not_counted_as_a_payment_taken(): void
    {
        Mail::fake();

        $student = $this->student();
        $course = $this->course(['name' => 'Laravel From Scratch', 'price' => 1500]);
        $payment = $this->requestPlace($student, $course);

        Coupon::create([
            'code' => 'FREEPLACE',
            'type' => Coupon::TYPE_FIXED,
            'value' => 1500,
            'is_active' => true,
        ]);

        $this->from($this->payUrl($payment))
            ->post($this->couponUrl($payment), ['code' => 'FREEPLACE'])
            ->assertSessionHasNoErrors();

        $this->assertSame(0, (int) $payment->fresh()->amount);

        $report = new RevenueReport(Carbon::now()->subDay(), Carbon::now()->addDay());
        $totals = $report->totals();

        $this->assertSame(0, (int) $totals['paid_count']);
        $this->assertSame(0, (int) $totals['collected']);
    }

    public function test_a_student_cannot_read_the_report(): void
    {
        Mail::fake();

        $this->requestPlace($this->student(), $this->course(['price' => 1500]));

        $this->actingAs(Student::factory()->create(), 'student');

        $this->get(route('admin.revenue.index'))->assertRedirect(route('admin.login'));
    }
}
