<?php

namespace Tests\Feature\Admin;

use App\Models\Course;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The screen the academy pays trainers from.
 *
 * The rule the tests protect: a payout is a row that is never edited, and the
 * balance is whatever the rows say afterwards, even when that is negative.
 */
class PayoutsScreenTest extends TestCase
{
    use RefreshDatabase;

    private function trainerWithPaidPlace(int $trainerAmount = 150000): Trainer
    {
        $trainer = Trainer::factory()->create(['name' => 'Money Trainer']);
        $course = Course::factory()->create(['name' => 'Earning Course', 'trainer_id' => $trainer->id]);
        $student = Student::factory()->create();

        Payment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'amount' => $trainerAmount,
            'trainer_amount' => $trainerAmount,
            'commission_amount' => 0,
            'commission_rate' => 0,
            'status' => Payment::PAID,
            'paid_at' => now(),
        ]);

        return $trainer;
    }

    public function test_the_list_shows_what_each_trainer_is_owed(): void
    {
        $this->signInAsAdmin();
        $trainer = $this->trainerWithPaidPlace();

        $response = $this->get(route('admin.payouts.index'));

        $response->assertOk();
        $response->assertSee('Money Trainer');
        $response->assertSee('1,500.00');
    }

    public function test_a_payout_is_recorded_and_comes_off_the_balance(): void
    {
        $this->signInAsAdmin();
        $trainer = $this->trainerWithPaidPlace();

        $response = $this->post(route('admin.payouts.store', $trainer->id), [
            'amount' => '1000',
            'paid_at' => now()->toDateString(),
            'method' => Payout::BANK_TRANSFER,
            'reference' => 'TRX-991',
        ]);

        $response->assertRedirect(route('admin.payouts.show', $trainer->id));
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('payouts', [
            'trainer_id' => $trainer->id,
            'amount' => 100000,
            'method' => Payout::BANK_TRANSFER,
            'reference' => 'TRX-991',
        ]);

        $page = $this->get(route('admin.payouts.show', $trainer->id));
        $page->assertOk();
        $page->assertSee('500.00');
        $page->assertSee('TRX-991');
    }

    public function test_paying_more_than_the_balance_is_recorded_and_warned_about(): void
    {
        $this->signInAsAdmin();
        $trainer = $this->trainerWithPaidPlace(150000);

        $response = $this->post(route('admin.payouts.store', $trainer->id), [
            'amount' => '2000',
            'paid_at' => now()->toDateString(),
            'method' => Payout::CASH,
        ]);

        $response->assertSessionHas('warning');
        $this->assertDatabaseHas('payouts', ['trainer_id' => $trainer->id, 'amount' => 200000]);

        // The row stands as recorded, and the balance is negative afterwards.
        $page = $this->get(route('admin.payouts.show', $trainer->id));
        $page->assertOk();
        $page->assertSee('-500.00');
    }

    public function test_the_trainers_page_lists_the_payments_the_balance_came_from(): void
    {
        $this->signInAsAdmin();
        $trainer = $this->trainerWithPaidPlace();

        $page = $this->get(route('admin.payouts.show', $trainer->id));

        $page->assertOk();
        $page->assertSee('Earning Course');
        $page->assertSee('Nothing has been paid out yet.');
    }

    public function test_a_payout_needs_a_day_and_a_method(): void
    {
        $this->signInAsAdmin();
        $trainer = $this->trainerWithPaidPlace();

        $this->post(route('admin.payouts.store', $trainer->id), ['amount' => '100'])
            ->assertSessionHasErrors(['paid_at', 'method']);

        $this->assertSame(0, Payout::count());
    }

    public function test_a_student_cannot_reach_the_payouts(): void
    {
        $student = Student::factory()->create();
        $trainer = Trainer::factory()->create();

        $this->actingAs($student, 'student');

        $this->get(route('admin.payouts.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.payouts.show', $trainer->id))->assertRedirect(route('admin.login'));
        $this->post(route('admin.payouts.store', $trainer->id), [
            'amount' => '100',
            'paid_at' => now()->toDateString(),
            'method' => Payout::CASH,
        ])->assertRedirect(route('admin.login'));
    }
}
