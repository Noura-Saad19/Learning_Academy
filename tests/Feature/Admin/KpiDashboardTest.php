<?php

namespace Tests\Feature\Admin;

use App\Models\Payment;
use App\Models\Student;
use App\Models\WaitingListEntry;
use App\Services\Payments\SettlePayment;
use App\Support\KpiReport;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Payments\PaymentScenario;

/**
 * The page the owner opens to see how the academy is doing.
 *
 * Every figure is checked against a small set of rows whose answer is known
 * before the page is asked: money that was paid inside the period and money
 * that was not, a place that is taken and one that is only being held, a
 * student who did something last week and one who stopped months ago.
 */
class KpiDashboardTest extends PaymentScenario
{
    /**
     * A payment nobody has paid, whose link and place are still good, so the
     * academy is still owed it.
     */
    private function owe(Payment $payment): Payment
    {
        $payment->update([
            'status' => Payment::UNPAID,
            'expired_at' => null,
            'pay_link_expires_at' => Carbon::now()->addDay(),
            'hold_expires_at' => Carbon::now()->addDay(),
        ]);

        return $payment->fresh();
    }

    /**
     * A payment nobody can pay any more: the place went back and the link ran
     * out.
     */
    private function lapse(Payment $payment): Payment
    {
        $payment->update([
            'status' => Payment::UNPAID,
            'expired_at' => Carbon::now()->subDay(),
            'pay_link_expires_at' => Carbon::now()->subDay(),
        ]);

        return $payment->fresh();
    }

    public function test_money_in_is_what_was_paid_inside_the_period_and_nothing_else(): void
    {
        Mail::fake();

        $course = $this->course(['price' => 1500]);
        $settle = app(SettlePayment::class);

        $settle->markPaid(
            $this->requestPlace($this->student('Mona Ibrahim', 'mona@example.com'), $course),
            'tx-1',
            Carbon::parse('2026-12-05 10:00:00')
        );

        // Paid, but in another month: it belongs to that month, not this one.
        $settle->markPaid(
            $this->requestPlace($this->student('Omar Adel', 'omar@example.com'), $course),
            'tx-2',
            Carbon::parse('2026-11-05 10:00:00')
        );

        $this->owe($this->requestPlace($this->student('Salma Nabil', 'salma@example.com'), $course));
        $this->lapse($this->requestPlace($this->student('Yara Fouad', 'yara@example.com'), $course));

        $this->admin();

        $this->get(route('admin.kpis.index', ['from' => '2026-12-01', 'to' => '2026-12-31']))
            ->assertOk()
            ->assertViewHas('moneyTotals', function ($totals) {
                return $totals['collected'] === 150000
                    && $totals['paid_count'] === 1
                    // the two unpaid ones are kept apart: one can still be
                    // paid, one cannot
                    && $totals['outstanding'] === 150000
                    && $totals['outstanding_count'] === 1
                    && $totals['lapsed'] === 150000
                    && $totals['lapsed_count'] === 1;
            })
            ->assertSee('1,500.00 EGP');
    }

    public function test_a_refund_comes_off_what_was_kept_and_not_out_of_what_came_in(): void
    {
        Mail::fake();

        $course = $this->course(['price' => 1500]);
        $settle = app(SettlePayment::class);

        $payment = $this->requestPlace($this->student('Mona Ibrahim', 'mona@example.com'), $course);
        $settle->markPaid($payment, 'tx-1', Carbon::parse('2026-12-05 10:00:00'));
        $settle->markRefunded($payment);

        $this->admin();

        $this->get(route('admin.kpis.index', ['from' => '2026-12-01', 'to' => '2026-12-31']))
            ->assertOk()
            ->assertViewHas('moneyTotals', function ($totals) {
                return $totals['collected'] === 150000
                    && $totals['refunded'] === 150000
                    && $totals['net'] === 0;
            });
    }

    public function test_new_students_are_counted_in_the_period_their_account_was_created(): void
    {
        Student::factory()->create(['created_at' => '2026-12-03 09:00:00']);
        Student::factory()->create(['created_at' => '2026-12-11 09:00:00']);
        Student::factory()->create(['created_at' => '2026-11-11 09:00:00']);

        $this->admin();

        $this->get(route('admin.kpis.index', ['from' => '2026-12-01', 'to' => '2026-12-31']))
            ->assertOk()
            ->assertViewHas('studentTotals', function ($totals) {
                return $totals['new'] === 2 && $totals['total'] === 3;
            });
    }

    public function test_places_asked_for_are_counted_by_the_answer_they_got(): void
    {
        $course = $this->course();

        foreach (['pending', 'approve', 'reject'] as $index => $status) {
            $student = Student::factory()->create();
            $student->courses()->attach($course->id, [
                'status' => $status,
                'created_at' => '2026-12-0'.($index + 4).' 09:00:00',
                'updated_at' => '2026-12-0'.($index + 4).' 09:00:00',
            ]);
        }

        $this->admin();

        $this->get(route('admin.kpis.index', ['from' => '2026-12-01', 'to' => '2026-12-31']))
            ->assertOk()
            ->assertViewHas('studentTotals', function ($totals) {
                return $totals['asked'] === 3
                    && $totals['waiting'] === 1
                    && $totals['approved'] === 1
                    && $totals['rejected'] === 1;
            });
    }

    public function test_a_course_is_full_when_every_place_is_taken_or_still_being_held(): void
    {
        Mail::fake();

        $full = $this->course(['name' => 'Full Course', 'capacity' => 2]);
        $room = $this->course(['name' => 'Room Course', 'capacity' => 4]);
        $open = $this->course(['name' => 'Open Course', 'capacity' => null]);

        // One place taken, one held by a request waiting to be paid for.
        $approved = Student::factory()->create();
        $approved->courses()->attach($full->id, ['status' => 'approve']);
        $this->owe($this->requestPlace($this->student('Held Hana', 'hana@example.com'), $full));

        // One place of four taken.
        $one = Student::factory()->create();
        $one->courses()->attach($room->id, ['status' => 'approve']);

        $this->admin();

        $this->get(route('admin.kpis.index'))
            ->assertOk()
            ->assertViewHas('courses', function ($rows) {
                $byName = collect($rows)->keyBy('name');

                return $rows[0]['name'] === 'Full Course'
                    && $byName['Full Course']['state'] === 'full'
                    && $byName['Full Course']['taken'] === 2
                    && $byName['Full Course']['fill'] === 100
                    && $byName['Full Course']['waiting'] === 0
                    && $byName['Room Course']['state'] === 'room'
                    && $byName['Room Course']['fill'] === 25
                    && $byName['Open Course']['state'] === 'open'
                    && $byName['Open Course']['fill'] === null;
            });
    }

    public function test_a_course_whose_places_are_held_by_offers_reads_full_on_both_pages(): void
    {
        Mail::fake();

        // One place, and it is promised to the front of the waiting list. The
        // course page has always counted that as taken; the report now counts
        // it the same way, because it is the same code counting.
        $course = $this->course(['name' => 'Offered Course', 'capacity' => 1]);

        WaitingListEntry::create([
            'course_id' => $course->id,
            'student_id' => Student::factory()->create()->id,
            'status' => WaitingListEntry::OFFERED,
            'source' => WaitingListEntry::SOURCE_COURSE_PAGE,
            'joined_at' => now()->subDay(),
            'offered_at' => now(),
            'offer_expires_at' => now()->addDay(),
        ]);

        $this->admin();

        $this->get(route('admin.kpis.index'))
            ->assertOk()
            ->assertViewHas('courses', function ($rows) {
                $row = collect($rows)->firstWhere('name', 'Offered Course');

                return $row['state'] === 'full' && $row['taken'] === 1 && $row['fill'] === 100;
            });

        $this->get(route('front.show', [$course->category_id, $course->id]))
            ->assertOk()
            ->assertSee(__('common.course_full'));
    }

    public function test_a_request_that_holds_nothing_is_waiting_and_a_held_one_is_not(): void
    {
        Mail::fake();

        $course = $this->course(['name' => 'Laravel From Scratch', 'capacity' => 10]);

        // One request that has paid nothing and holds nothing: it is waiting
        // for an answer, not taking a place.
        $waiting = Student::factory()->create();
        $waiting->courses()->attach($course->id, ['status' => 'pending']);

        // One request inside its payment window: it holds a place, so it is
        // not in the waiting count.
        $this->owe($this->requestPlace($this->student('Held Hana', 'hana@example.com'), $course));

        $this->admin();

        $this->get(route('admin.kpis.index'))
            ->assertOk()
            ->assertViewHas('courses', function ($rows) {
                return $rows[0]['taken'] === 1
                    && $rows[0]['waiting'] === 1
                    && $rows[0]['fill'] === 10;
            });
    }

    public function test_a_student_who_did_something_last_week_is_active_and_one_who_stopped_is_quiet(): void
    {
        $course = $this->course();

        $quiet = Student::factory()->create([
            'name' => 'Quiet Qadri',
            'created_at' => Carbon::now()->subDays(200),
        ]);
        $quiet->courses()->attach($course->id, [
            'status' => 'pending',
            'created_at' => Carbon::now()->subDays(90),
            'updated_at' => Carbon::now()->subDays(90),
        ]);

        $active = Student::factory()->create([
            'name' => 'Active Adel',
            'created_at' => Carbon::now()->subDays(120),
        ]);
        $active->courses()->attach($course->id, [
            'status' => 'pending',
            'created_at' => Carbon::now()->subDays(5),
            'updated_at' => Carbon::now()->subDays(5),
        ]);

        // Joined last week and has not done anything yet: not quiet, because
        // they have not had the chance.
        Student::factory()->create([
            'name' => 'New Nour',
            'created_at' => Carbon::now()->subDays(3),
        ]);

        $this->admin();

        $this->get(route('admin.kpis.index'))
            ->assertOk()
            ->assertViewHas('activity', function ($activity) {
                return $activity['active'] === 1
                    && $activity['quiet'] === 1
                    && $activity['new'] === 1
                    && $activity['total'] === 3
                    && count($activity['quiet_students']) === 1
                    && $activity['quiet_students'][0]['name'] === 'Quiet Qadri'
                    && $activity['quiet_students'][0]['action'] === 'asked'
                    && $activity['quiet_students'][0]['days'] === 90;
            });
    }

    public function test_paying_counts_as_activity_even_when_the_request_is_old(): void
    {
        Mail::fake();

        $course = $this->course();

        $student = $this->student('Paying Passant', 'passant@example.com');
        $student->created_at = Carbon::now()->subDays(200);
        $student->save();

        $payment = $this->requestPlace($student, $course);

        // The request itself is old, so asking is not what makes this student
        // active. The payment is.
        $student->courses()->updateExistingPivot($course->id, [
            'created_at' => Carbon::now()->subDays(150),
        ]);

        app(SettlePayment::class)->markPaid($payment, 'tx-1', Carbon::now()->subDays(4));

        $this->admin();

        $this->get(route('admin.kpis.index'))
            ->assertOk()
            ->assertViewHas('activity', function ($activity) {
                return $activity['active'] === 1
                    && $activity['quiet'] === 0
                    && $activity['new'] === 0;
            });
    }

    public function test_the_period_comes_from_the_address_bar_and_falls_back_to_this_month(): void
    {
        $this->admin();

        $this->get(route('admin.kpis.index', ['from' => '2026-11-01', 'to' => '2026-11-30']))
            ->assertOk()
            ->assertViewHas('report', function (KpiReport $report) {
                return $report->fromInput() === '2026-11-01' && $report->toInput() === '2026-11-30';
            });

        // A date that is not one falls back instead of failing the page.
        $this->get(route('admin.kpis.index', ['from' => 'not-a-date', 'to' => 'nonsense']))
            ->assertOk()
            ->assertViewHas('report', function (KpiReport $report) {
                return $report->fromInput() === Carbon::now()->startOfMonth()->format('Y-m-d');
            });
    }

    public function test_the_page_reads_in_arabic(): void
    {
        $this->admin();

        $this->withSession(['locale' => 'ar'])
            ->get(route('admin.kpis.index'))
            ->assertOk()
            ->assertSee('مؤشرات الأداء')
            ->assertDontSee('admin.kpis.title');
    }
}
