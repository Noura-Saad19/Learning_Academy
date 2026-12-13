<?php

namespace Tests\Feature\Trainer;

use App\Models\Student;
use App\Models\Trainer;
use App\Support\LocalTrainerDemo;
use Database\Seeders\DemoTrainerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class DemoTrainerSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_local_database_seed_provisions_a_trainer_who_can_sign_in_immediately(): void
    {
        $this->app->instance('env', 'local');
        $this->seed();

        $trainer = $this->demo();
        $this->assertTrue(Hash::check(DemoTrainerSeeder::PASSWORD, $trainer->password));
        $this->assertNotSame(DemoTrainerSeeder::PASSWORD, $trainer->password);
        $this->assertDatabaseCount('trainers', 6);
        $this->assertSame(1, $trainer->courses()->count());

        $this->withSession(['_token' => 'demo-test-csrf-token']);
        $this->post('/trainer/login', $this->credentials() + ['_token' => session()->token()])->assertRedirect('/trainer');
        $this->assertAuthenticatedAs($trainer, 'trainer');
        $this->get('/trainer')->assertOk()->assertSee('Demo Pending Student')->assertSee('Trainer Demo Workshop')
            ->assertViewHas('enrolledCount', 1)
            ->assertViewHas('requests', fn ($requests) => $requests->total() === 1);
        $this->get('/trainer/courses/'.$trainer->courses()->firstOrFail()->id)->assertOk()->assertSee('Demo Enrolled Student');
    }

    public function test_course_and_accounts_are_not_duplicated_or_rewritten_on_reseed(): void
    {
        $this->app->instance('env', 'local');
        $existing = Trainer::factory()->create(['name' => 'Demo Trainer']);
        $existing->email = 'existing@example.test';
        $existing->password = Hash::make('unchanged-trainer-password');
        $existing->save();

        $this->seed(DemoTrainerSeeder::class);
        $demo = $this->demo();
        $demo->password = Hash::make('chosen-demo-password');
        $demo->save();
        $course = $demo->courses()->firstOrFail();
        DB::table('course_student')->where('course_id', $course->id)->where('status', 'pending')->update(['status' => 'reject']);
        $this->seed(DemoTrainerSeeder::class);

        $this->assertSame($existing->password, $existing->fresh()->password);
        $this->assertSame('existing@example.test', $existing->fresh()->email);
        $this->assertSame($demo->password, $this->demo()->password);
        $this->assertDatabaseCount('trainers', 2);
        $this->assertDatabaseCount('courses', 1);
        $this->assertDatabaseCount('students', 2);
        $this->assertDatabaseCount('course_student', 2);
        $this->assertDatabaseHas('course_student', ['course_id' => $course->id, 'status' => 'reject']);
    }

    public function test_created_demo_course_does_not_attach_an_existing_student_with_a_matching_email(): void
    {
        $this->app->instance('env', 'local');
        $real = Student::factory()->create(['email' => 'trainer-demo-pending@learningacademy.test']);
        $this->seed(DemoTrainerSeeder::class);
        $this->assertDatabaseMissing('course_student', ['student_id' => $real->id]);
        $this->assertDatabaseCount('course_student', 1);
    }

    public function test_production_seeding_never_creates_trainer_demo_data(): void
    {
        $this->app->instance('env', 'production');
        $this->artisan('db:seed', ['--class' => DemoTrainerSeeder::class, '--force' => true])->assertExitCode(0);
        $this->assertDatabaseCount('trainers', 0);
        $this->assertDatabaseCount('courses', 0);
        $this->assertDatabaseCount('students', 0);
        $this->assertDatabaseCount('course_student', 0);
        $this->artisan('db:seed', ['--force' => true])->assertExitCode(0);
        $this->assertDatabaseCount('trainers', 5);
        $this->assertDatabaseCount('courses', 18);
        $this->assertDatabaseMissing('trainers', ['email' => LocalTrainerDemo::EMAIL]);
    }

    public function test_an_imported_demo_account_cannot_log_in_or_reuse_an_active_session_in_production(): void
    {
        $this->app->instance('env', 'local');
        $this->seed(DemoTrainerSeeder::class);
        $this->withSession(['_token' => 'demo-test-csrf-token']);
        $this->post('/trainer/login', $this->credentials() + ['_token' => session()->token()])->assertRedirect('/trainer');
        $this->get('/trainer')->assertOk();

        $this->app->instance('env', 'production');
        $this->get('/trainer')->assertRedirect('/trainer/login');
        $this->assertGuest('trainer');
        Auth::forgetGuards();
        $this->post('/trainer/login', $this->credentials() + ['_token' => session()->token()])->assertSessionHasErrorsIn('trainer', 'email');
        $this->assertGuest('trainer');
    }

    public function test_demo_email_is_reserved_and_cannot_receive_reset_links_or_redeem_one(): void
    {
        Notification::fake();
        $this->app->instance('env', 'local');
        $trainer = Trainer::factory()->create();
        $this->artisan('academy:trainer-email', ['trainer' => $trainer->id, 'email' => strtoupper(LocalTrainerDemo::EMAIL)])->assertExitCode(1);
        $this->assertNull($trainer->fresh()->email);

        $this->seed(DemoTrainerSeeder::class);
        $demo = $this->demo();
        $this->withSession(['_token' => 'demo-test-csrf-token']);
        $this->post('/trainer/forgot-password', ['email' => $demo->email, '_token' => session()->token()])->assertRedirect('/trainer/forgot-password');
        Notification::assertNothingSent();
        $this->assertDatabaseCount('trainer_password_resets', 0);

        $token = Password::broker('trainers')->createToken($demo);
        $this->get('/trainer/reset-password/'.$token.'?email='.$demo->email)->assertRedirect('/trainer/reset-password');
        $this->post('/trainer/reset-password', [
            'password' => 'Unexpected-Password-Update1', 'password_confirmation' => 'Unexpected-Password-Update1', '_token' => session()->token(),
        ])->assertSessionHasErrorsIn('trainer', 'email');
        $this->assertSame($demo->password, $demo->fresh()->password);
    }

    private function demo(): Trainer
    {
        return Trainer::where('email', LocalTrainerDemo::EMAIL)->firstOrFail();
    }

    private function credentials(): array
    {
        return ['email' => LocalTrainerDemo::EMAIL, 'password' => DemoTrainerSeeder::PASSWORD];
    }
}
