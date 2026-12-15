<?php

namespace Tests\Feature\Trainer;

use App\Models\Coupon;
use App\Models\Course;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * The trainer's own coupons: what they may write, what they may not, and what
 * the page says about a code the academy has not answered yet.
 *
 * The rule the screen carries is Noura's: a trainer writes the code, the academy
 * lets it out, and an approved code is never edited - it may already have been
 * used, so a trainer who wants other terms writes another code.
 */
class CouponWorkshopTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'midnight-academy-472';

    public function test_a_coupon_a_trainer_writes_waits_for_the_academy(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create(['name' => 'Laravel Basics']);
        $this->signIn($trainer);

        $this->get(route('trainer.coupons.create'))
            ->assertOk()
            ->assertSee(__('trainer.coupons.create_title'));

        $this->post(route('trainer.coupons.store'), [
            'code' => ' autumn 20 ',
            'type' => Coupon::TYPE_PERCENT,
            'value' => 20,
            'course_id' => $course->id,
            'max_uses' => 5,
        ])->assertRedirect(route('trainer.coupons.index'))
            ->assertSessionHasNoErrors();

        $coupon = Coupon::firstOrFail();

        $this->assertSame('AUTUMN20', $coupon->code);
        $this->assertSame($trainer->id, $coupon->trainer_id);
        $this->assertSame($course->id, $coupon->course_id);
        $this->assertNull($coupon->approved_at, 'A trainer coupon must wait for the academy.');
        $this->assertSame('awaiting', $coupon->approvalState());

        $this->get(route('trainer.coupons.index'))
            ->assertOk()
            ->assertSee('AUTUMN20')
            ->assertSee(__('trainer.coupons.states.awaiting'));
    }

    public function test_a_trainer_cannot_write_a_code_for_another_trainers_course(): void
    {
        $trainer = $this->trainer();
        $someoneElse = $this->trainer();
        $theirs = Course::factory()->for($someoneElse)->create();
        $this->signIn($trainer);

        $this->from(route('trainer.coupons.create'))
            ->post(route('trainer.coupons.store'), [
                'code' => 'NOTMINE',
                'type' => Coupon::TYPE_PERCENT,
                'value' => 10,
                'course_id' => $theirs->id,
            ])->assertSessionHasErrors('course_id');

        $this->assertSame(0, Coupon::count());
    }

    public function test_a_percentage_cannot_be_more_than_the_whole_fee(): void
    {
        $trainer = $this->trainer();
        Course::factory()->for($trainer)->create();
        $this->signIn($trainer);

        $this->from(route('trainer.coupons.create'))
            ->post(route('trainer.coupons.store'), [
                'code' => 'TOOMUCH',
                'type' => Coupon::TYPE_PERCENT,
                'value' => 150,
            ])->assertSessionHasErrors('value');

        $this->assertSame(0, Coupon::count());
    }

    public function test_a_coupon_is_never_edited_only_written(): void
    {
        // The screen carries the decision by having no edit at all: a code that
        // was approved may already have been used, and a refusal is answered by
        // writing another code, not by rewriting the refused one.
        $this->assertFalse(Route::has('trainer.coupons.edit'));
        $this->assertFalse(Route::has('trainer.coupons.update'));
        $this->assertFalse(Route::has('trainer.coupons.destroy'));

        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $coupon = Coupon::create([
            'code' => 'APPROVED10',
            'type' => Coupon::TYPE_PERCENT,
            'value' => 10,
            'course_id' => $course->id,
            'trainer_id' => $trainer->id,
            'approved_at' => now(),
            'is_active' => true,
        ]);
        $this->signIn($trainer);

        $this->post('/trainer/coupons/'.$coupon->id)->assertStatus(404);
        $this->get('/trainer/coupons/'.$coupon->id.'/edit')->assertStatus(404);
    }

    public function test_the_trainers_own_page_reads_in_arabic(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create(['name' => 'Arabic Course']);
        Coupon::create([
            'code' => 'RAMADAN25',
            'type' => Coupon::TYPE_PERCENT,
            'value' => 25,
            'course_id' => $course->id,
            'trainer_id' => $trainer->id,
            'is_active' => true,
        ]);
        $this->signIn($trainer);

        $this->withSession(['locale' => 'ar'])->get(route('trainer.coupons.index'))
            ->assertOk()
            ->assertSee('RAMADAN25')
            ->assertSee('بانتظار الأكاديمية')
            ->assertDontSee('Waiting for the academy');
    }

    private function signIn(Trainer $trainer): void
    {
        Auth::forgetGuards();
        $this->post('/trainer/login', ['email' => $trainer->email, 'password' => self::PASSWORD])->assertRedirect('/trainer');
    }

    private function trainer(): Trainer
    {
        $trainer = Trainer::factory()->create();
        $trainer->email = 'trainer'.$trainer->id.'@example.test';
        $trainer->password = Hash::make(self::PASSWORD);
        $trainer->save();

        return $trainer;
    }
}
