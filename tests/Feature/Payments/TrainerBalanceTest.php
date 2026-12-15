<?php

namespace Tests\Feature\Payments;

use App\Models\Coupon;
use App\Models\Course;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\Student;
use App\Models\Trainer;
use App\Support\TrainerBalance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * What the academy owes a trainer, and the rows it is worked out from.
 *
 * The balance is never stored, so these tests are the definition: a paid place
 * is the trainer's share of it, their own codes come off their own share, a
 * refund takes back the same proportion, and every payout comes off the top.
 */
class TrainerBalanceTest extends TestCase
{
    use RefreshDatabase;

    private function trainer(): Trainer
    {
        return Trainer::factory()->create(['name' => 'Money Trainer']);
    }

    private function paidPayment(Trainer $trainer, int $trainerAmount = 150000, int $commission = 0, int $total = 150000, string $status = Payment::PAID): Payment
    {
        $course = Course::factory()->create(['name' => 'Earning Course', 'trainer_id' => $trainer->id]);
        $student = Student::factory()->create();

        return Payment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'amount' => $total,
            'trainer_amount' => $trainerAmount,
            'commission_rate' => $commission > 0 ? 10 : 0,
            'commission_amount' => $commission,
            'status' => $status,
            'paid_at' => now(),
        ]);
    }

    public function test_a_paid_place_is_the_trainers_share_and_the_commission_is_not(): void
    {
        $trainer = $this->trainer();
        $this->paidPayment($trainer, 150000, 15000, 165000);

        $summary = TrainerBalance::summary($trainer);

        $this->assertSame(150000, $summary['earned']);
        $this->assertSame(0, $summary['coupons']);
        $this->assertSame(0, $summary['refunded']);
        $this->assertSame(0, $summary['payouts']);
        $this->assertSame(150000, $summary['balance']);
    }

    public function test_a_code_the_trainer_wrote_comes_off_the_trainers_own_share(): void
    {
        $trainer = $this->trainer();
        $payment = $this->paidPayment($trainer, 150000, 0, 150000);

        $coupon = Coupon::create([
            'code' => 'TRAINER10',
            'type' => Coupon::TYPE_FIXED,
            'value' => 100,
            'is_active' => true,
            'trainer_id' => $trainer->id,
        ]);

        DB::table('coupon_redemptions')->insert([
            'coupon_id' => $coupon->id,
            'payment_id' => $payment->id,
            'code' => 'TRAINER10',
            'amount_off' => 10000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $summary = TrainerBalance::summary($trainer);

        $this->assertSame(10000, $summary['coupons']);
        $this->assertSame(140000, $summary['balance']);
    }

    public function test_a_code_the_academy_wrote_leaves_the_trainer_whole(): void
    {
        $trainer = $this->trainer();
        $payment = $this->paidPayment($trainer, 150000, 0, 150000);

        $coupon = Coupon::create([
            'code' => 'ACADEMY10',
            'type' => Coupon::TYPE_FIXED,
            'value' => 100,
            'is_active' => true,
        ]);

        DB::table('coupon_redemptions')->insert([
            'coupon_id' => $coupon->id,
            'payment_id' => $payment->id,
            'code' => 'ACADEMY10',
            'amount_off' => 10000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $summary = TrainerBalance::summary($trainer);

        $this->assertSame(0, $summary['coupons']);
        $this->assertSame(150000, $summary['balance']);
    }

    public function test_a_refund_takes_back_the_same_proportion_of_the_trainers_share(): void
    {
        $trainer = $this->trainer();
        $payment = $this->paidPayment($trainer, 150000, 15000, 165000);

        DB::table('payment_refunds')->insert([
            'payment_id' => $payment->id,
            'number' => 'RF-2026-0001',
            'amount' => 82500,
            'currency' => 'EGP',
            'method' => 'cash',
            'refunded_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $summary = TrainerBalance::summary($trainer);

        // Half the place was given back, so half the trainer's share goes too.
        $this->assertSame(75000, $summary['refunded']);
        $this->assertSame(75000, $summary['balance']);
    }

    public function test_a_payout_comes_off_the_balance(): void
    {
        $trainer = $this->trainer();
        $this->paidPayment($trainer, 150000, 15000, 165000);

        Payout::create([
            'trainer_id' => $trainer->id,
            'amount' => 100000,
            'paid_at' => now()->toDateString(),
            'method' => Payout::BANK_TRANSFER,
            'reference' => 'TRX-991',
        ]);

        $summary = TrainerBalance::summary($trainer);

        $this->assertSame(100000, $summary['payouts']);
        $this->assertSame(50000, $summary['balance']);
    }

    public function test_a_refund_after_a_payout_leaves_the_payout_alone_and_the_balance_negative(): void
    {
        $trainer = $this->trainer();
        $payment = $this->paidPayment($trainer, 150000, 0, 150000);

        $payout = Payout::create([
            'trainer_id' => $trainer->id,
            'amount' => 150000,
            'paid_at' => now()->toDateString(),
            'method' => Payout::CASH,
        ]);

        DB::table('payment_refunds')->insert([
            'payment_id' => $payment->id,
            'number' => 'RF-2026-0002',
            'amount' => 150000,
            'currency' => 'EGP',
            'method' => 'cash',
            'refunded_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $summary = TrainerBalance::summary($trainer);

        $this->assertSame(-150000, $summary['balance']);
        // The payout row is history: it is not rewritten to make the balance look better.
        $this->assertSame(150000, (int) $payout->fresh()->amount);
    }

    public function test_money_that_never_arrived_is_not_counted(): void
    {
        $trainer = $this->trainer();
        $this->paidPayment($trainer, 150000, 0, 150000, Payment::UNPAID);
        $this->paidPayment($trainer, 150000, 0, 150000, Payment::FAILED);

        $summary = TrainerBalance::summary($trainer);

        $this->assertSame(0, $summary['earned']);
        $this->assertSame(0, $summary['balance']);
    }

    public function test_a_payment_from_before_the_split_was_stored_still_pays_the_trainer(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->create(['trainer_id' => $trainer->id]);
        $student = Student::factory()->create();

        // A row written before trainer_amount existed: nothing but what the
        // student was charged, and the rate the academy charges on that course.
        Payment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'amount' => 165000,
            'commission_rate' => 10,
            'status' => Payment::PAID,
            'paid_at' => now(),
        ]);

        // 1,650.00 charged with a 10% share on top: the trainer's part is 1,500.00.
        $this->assertSame(150000, TrainerBalance::summary($trainer)['balance']);
    }

    public function test_another_trainers_money_is_not_in_the_balance(): void
    {
        $mine = $this->trainer();
        $theirs = Trainer::factory()->create();

        $this->paidPayment($mine, 150000);
        $this->paidPayment($theirs, 900000);

        $this->assertSame(150000, TrainerBalance::summary($mine)['balance']);
    }
}
