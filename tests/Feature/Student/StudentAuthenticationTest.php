<?php

namespace Tests\Feature\Student;

use App\Mail\StudentVerifyEmail;
use App\Models\Admin;
use App\Models\Student;
use App\Models\Trainer;
use Database\Seeders\DemoStudentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class StudentAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_the_login_page_renders(): void
    {
        $this->get(route('student.login'))
            ->assertOk()
            ->assertSee('Log in to your account');
    }

    public function test_a_student_signs_in(): void
    {
        $student = $this->studentWithPassword();

        $response = $this->post(route('student.doLogin'), [
            'email' => 'mona@example.com',
            'password' => 'secret-password',
        ]);

        $response->assertRedirect(route('student.enrollments'));
        $this->assertAuthenticatedAs($student, 'student');
    }

    public function test_a_student_cannot_sign_in_with_a_wrong_password(): void
    {
        $this->studentWithPassword();

        $response = $this->from(route('student.login'))->post(route('student.doLogin'), [
            'email' => 'mona@example.com',
            'password' => 'not-the-password',
        ]);

        $response->assertRedirect(route('student.login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest('student');
    }

    public function test_a_student_without_a_password_cannot_sign_in(): void
    {
        Student::create(['name' => 'Mona', 'email' => 'mona@example.com']);

        $response = $this->from(route('student.login'))->post(route('student.doLogin'), [
            'email' => 'mona@example.com',
            'password' => 'anything',
        ]);

        $response->assertRedirect(route('student.login'));
        $this->assertGuest('student');
    }

    public function test_sign_in_requires_an_email_and_a_password(): void
    {
        $response = $this->post(route('student.doLogin'), []);

        $response->assertSessionHasErrors(['email', 'password']);
        $this->assertGuest('student');
    }

    public function test_a_student_signs_out(): void
    {
        $student = $this->studentWithPassword();
        $this->actingAs($student, 'student');

        $response = $this->post(route('student.logout'));

        $response->assertRedirect(route('student.login'));
        $this->assertGuest('student');
    }

    public function test_a_new_student_registers_and_is_sent_a_verification_link(): void
    {

        $this->fakeBreachService();
        Mail::fake();

        $response = $this->post(route('student.doRegister'), [
            'name' => 'Nada Hassan',
            'email' => 'nada@example.com',
            'phone' => '01012345678',
            'password' => 'Another-Secret1',
            'password_confirmation' => 'Another-Secret1',
        ]);

        $student = Student::where('email', 'nada@example.com')->firstOrFail();

        $response->assertRedirect(route('student.verification.notice'));
        $this->assertGuest('student');
        $this->assertSame('Nada Hassan', $student->name);
        $this->assertTrue(Hash::check('Another-Secret1', $student->password));
        $this->assertFalse($student->hasVerifiedEmail());
        Mail::assertQueued(StudentVerifyEmail::class, function ($mail) {
            return $mail->hasTo('nada@example.com');
        });
    }

    public function test_registering_takes_over_an_enrolled_email_without_creating_a_second_student(): void
    {

        $this->fakeBreachService();
        Mail::fake();

        $student = Student::create(['name' => 'Mona', 'email' => 'mona@example.com']);

        $response = $this->post(route('student.doRegister'), [
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
            'phone' => '01012345678',
            'password' => 'Another-Secret1',
            'password_confirmation' => 'Another-Secret1',
        ]);

        $response->assertRedirect(route('student.verification.notice'));
        $this->assertSame(1, Student::count());
        $this->assertGuest('student');

        $student->refresh();
        $this->assertTrue(Hash::check('Another-Secret1', $student->password));
        $this->assertSame('Mona', $student->name);
        $this->assertFalse($student->hasVerifiedEmail());
    }

    public function test_a_verified_account_cannot_be_registered_again(): void
    {

        $this->fakeBreachService();
        $student = $this->studentWithPassword();

        $response = $this->from(route('student.register'))->post(route('student.doRegister'), [
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
            'phone' => '01012345678',
            'password' => 'Another-Secret1',
            'password_confirmation' => 'Another-Secret1',
        ]);

        $response->assertRedirect(route('student.register'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest('student');
        $this->assertTrue(Hash::check('secret-password', $student->fresh()->password));
    }

    public function test_registration_needs_a_name_a_valid_email_and_a_confirmed_password(): void
    {

        $this->fakeBreachService();
        $response = $this->post(route('student.doRegister'), [
            'name' => '',
            'email' => 'not-an-email',
            'phone' => '01012345678',
            'password' => 'short',
            'password_confirmation' => 'different',
        ]);

        $response->assertSessionHasErrors(['name', 'email', 'password']);
        $this->assertDatabaseCount('students', 0);
    }

    public function test_a_new_password_must_hold_up_to_guessing(): void
    {

        $this->fakeBreachService();
        Mail::fake();

        $response = $this->post(route('student.doRegister'), [
            'name' => 'Nada Hassan',
            'email' => 'nada@example.com',
            'phone' => '01012345678',
            'password' => 'anothersecret1',
            'password_confirmation' => 'anothersecret1',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertDatabaseCount('students', 0);
        Mail::assertNothingSent();
    }

    public function test_the_register_form_names_the_confirm_field_and_marks_its_fields_required(): void
    {
        $this->get(route('student.register'))
            ->assertOk()
            ->assertSee('Confirm password')
            ->assertDontSee('Repeat password')
            ->assertSee('aria-required="true"', false);
    }

    public function test_a_signed_in_student_is_sent_to_their_own_area_instead_of_the_login_form(): void
    {
        $this->actingAs($this->studentWithPassword(), 'student');

        $this->get(route('student.login'))->assertRedirect(route('student.enrollments'));
    }

    public function test_a_signed_in_student_is_sent_to_their_own_area_instead_of_the_register_form(): void
    {
        $this->actingAs($this->studentWithPassword(), 'student');

        $this->get(route('student.register'))->assertRedirect(route('student.enrollments'));
    }

    /**
     * The form she posted: a register page left open in one tab while another
     * tab signed in. Its token belongs to a session that has since been
     * replaced, so the post could only fail; it is now answered with the
     * student's own area instead of being processed.
     */
    public function test_a_signed_in_student_cannot_post_the_register_form_for_a_second_account(): void
    {
        Mail::fake();

        $student = $this->studentWithPassword();
        $this->actingAs($student, 'student');

        $response = $this->post(route('student.doRegister'), [
            'phone' => '01012345678',
            'name' => 'Nada Hassan',
            'email' => 'nada@example.com',
            'password' => 'Another-Secret1',
            'password_confirmation' => 'Another-Secret1',
        ]);

        $response->assertRedirect(route('student.enrollments'));

        // No second account, no verification mail for one, and the student who
        // posted it is still the one holding the session.
        $this->assertDatabaseCount('students', 1);
        $this->assertDatabaseMissing('students', ['email' => 'nada@example.com']);
        Mail::assertNothingSent();
        $this->assertAuthenticatedAs($student, 'student');
    }

    public function test_a_signed_in_student_cannot_post_the_login_form_as_somebody_else(): void
    {
        $student = $this->studentWithPassword();

        $this->studentWithPassword([
            'name' => 'Nada Hassan',
            'email' => 'nada@example.com',
            'password' => Hash::make('another-secret-password'),
        ]);

        $this->actingAs($student, 'student');

        $response = $this->post(route('student.doLogin'), [
            'email' => 'nada@example.com',
            'password' => 'another-secret-password',
        ]);

        $response->assertRedirect(route('student.enrollments'));
        $this->assertAuthenticatedAs($student, 'student');
    }

    public function test_a_signed_out_visitor_still_gets_both_forms(): void
    {
        $this->get(route('student.login'))->assertOk()->assertSee('Log in to your account');
        $this->get(route('student.register'))->assertOk()->assertSee('Create your account');
    }

    /**
     * The form she posted: a register page left open from before the sign-in in
     * another tab. Its token belongs to the session that sign-in replaced, so
     * the post is refused, and the answer is who they are signed in as rather
     * than "reload the page and send it again".
     */
    public function test_a_stale_register_form_from_a_signed_in_student_gets_the_signed_in_answer(): void
    {
        // The test runner skips the token check; this makes it apply, which is
        // what the tab left open before the sign-in runs into.
        $this->app['env'] = 'local';

        Mail::fake();

        $student = $this->studentWithPassword();
        $this->actingAs($student, 'student');

        $response = $this->post(route('student.doRegister'), [
            'phone' => '01012345678',
            'name' => 'Nada Hassan',
            'email' => 'nada@example.com',
            'password' => 'Another-Secret1',
            'password_confirmation' => 'Another-Secret1',
        ]);

        $response->assertRedirect(route('student.enrollments'));
        $response->assertSessionHasErrors([
            'account' => 'You are already signed in as mona@example.com. To create a second account, sign out first.',
        ]);

        $this->assertDatabaseCount('students', 1);
        $this->assertDatabaseMissing('students', ['email' => 'nada@example.com']);
        Mail::assertNothingSent();
        $this->assertAuthenticatedAs($student, 'student');
    }

    public function test_a_stale_login_form_from_a_signed_in_student_gets_the_signed_in_answer(): void
    {
        $this->app['env'] = 'local';

        $student = $this->studentWithPassword();
        $this->actingAs($student, 'student');

        $response = $this->post(route('student.doLogin'), [
            'email' => 'mona@example.com',
            'password' => 'secret-password',
        ]);

        $response->assertRedirect(route('student.enrollments'));
        $response->assertSessionHasErrors([
            'account' => 'You are already signed in as mona@example.com. To create a second account, sign out first.',
        ]);
        $this->assertAuthenticatedAs($student, 'student');
    }

    public function test_a_stale_form_from_a_signed_in_student_answers_the_script_with_their_state(): void
    {
        $this->app['env'] = 'local';

        $student = $this->studentWithPassword();
        $this->actingAs($student, 'student');

        $response = $this->postJson(route('student.doRegister'), [
            'name' => 'Nada Hassan',
            'email' => 'nada@example.com',
            'password' => 'Another-Secret1',
            'password_confirmation' => 'Another-Secret1',
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'ok' => false,
            'signed_in_as' => 'mona@example.com',
            'sign_out_url' => route('student.logout'),
        ]);
        $this->assertDatabaseCount('students', 1);
    }

    public function test_a_stale_form_from_a_signed_out_visitor_keeps_the_expired_session_answer(): void
    {
        $this->app['env'] = 'local';

        $response = $this->from(route('student.register'))->post(route('student.doRegister'), [
            'phone' => '01012345678',
            'name' => 'Nada Hassan',
            'email' => 'nada@example.com',
            'password' => 'Another-Secret1',
            'password_confirmation' => 'Another-Secret1',
        ]);

        // Back on the form they were filling in, with what they typed still
        // there: the sign-in page is not the answer, and neither is throwing
        // away five fields over a token that is a few minutes old.
        $response->assertRedirect(route('student.register'));
        $response->assertSessionHasErrors('form');
        $this->assertStringContainsString('session expired', session('errors')->first('form'));
        $this->assertSame('nada@example.com', session('_old_input.email'));
        $this->assertArrayNotHasKey('password', session('_old_input'));
        $this->assertDatabaseCount('students', 0);
        $this->assertGuest('student');
    }

    public function test_a_stale_token_on_another_student_form_keeps_the_generic_answer(): void
    {
        $this->app['env'] = 'local';

        $student = $this->studentWithPassword();
        $this->actingAs($student, 'student');

        $response = $this->from(route('student.profile.edit'))->post(route('student.profile.update'), [
            'name' => 'Someone Else',
            'email' => 'someone-else@example.com',
        ]);

        $response->assertRedirect(route('student.profile.edit'));
        $response->assertSessionHasErrors('form');
        $this->assertStringContainsString('session expired', session('errors')->first('form'));
        $this->assertSame('someone-else@example.com', session('_old_input.email'));
        $this->assertSame('Mona Ibrahim', $student->fresh()->name);
    }

    public function test_five_failed_student_sign_ins_lock_that_email_and_ip_out(): void
    {
        $this->seed(DemoStudentSeeder::class);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from(route('student.login'))->post(route('student.doLogin'), [
                'email' => DemoStudentSeeder::EMAIL,
                'password' => 'not-the-password',
            ])->assertRedirect(route('student.login'));
        }

        $response = $this->from(route('student.login'))->post(route('student.doLogin'), [
            'email' => DemoStudentSeeder::EMAIL,
            'password' => 'not-the-password',
        ]);

        $response->assertRedirect(route('student.login'));
        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString(
            'Too many failed sign-in attempts. Please wait 15 minutes and try again.',
            session('errors')->first('email')
        );
        $this->assertGuest('student');
    }

    public function test_the_right_student_password_is_refused_while_the_lock_holds(): void
    {
        $this->seed(DemoStudentSeeder::class);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('student.doLogin'), [
                'email' => DemoStudentSeeder::EMAIL,
                'password' => 'not-the-password',
            ]);
        }

        $response = $this->post(route('student.doLogin'), [
            'email' => DemoStudentSeeder::EMAIL,
            'password' => DemoStudentSeeder::PASSWORD,
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest('student');
    }

    public function test_a_good_student_sign_in_clears_the_failed_attempts(): void
    {
        $this->seed(DemoStudentSeeder::class);

        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->post(route('student.doLogin'), [
                'email' => DemoStudentSeeder::EMAIL,
                'password' => 'not-the-password',
            ]);
        }

        $this->post(route('student.doLogin'), [
            'email' => DemoStudentSeeder::EMAIL,
            'password' => DemoStudentSeeder::PASSWORD,
        ])->assertRedirect(route('student.enrollments'));

        $this->assertAuthenticated('student');
        $this->post(route('student.logout'));

        // The count started again, so four more failures are still not a lock.
        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->post(route('student.doLogin'), [
                'email' => DemoStudentSeeder::EMAIL,
                'password' => 'not-the-password',
            ]);
        }

        $this->post(route('student.doLogin'), [
            'email' => DemoStudentSeeder::EMAIL,
            'password' => 'not-the-password',
        ]);

        $this->assertStringContainsString(
            'These credentials do not match our records.',
            session('errors')->first('email')
        );
    }

    public function test_the_student_lock_does_not_follow_another_email_or_another_ip(): void
    {
        $this->seed(DemoStudentSeeder::class);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('student.doLogin'), [
                'email' => DemoStudentSeeder::EMAIL,
                'password' => 'not-the-password',
            ]);
        }

        // Another address from the same IP is not locked.
        $this->post(route('student.doLogin'), [
            'email' => 'someone-else@example.com',
            'password' => 'not-the-password',
        ])->assertSessionHasErrors('email');

        $this->assertStringContainsString(
            'These credentials do not match our records.',
            session('errors')->first('email')
        );

        // The locked address is not locked from another IP.
        $this->withServerVariables(['REMOTE_ADDR' => '10.9.8.7'])->post(route('student.doLogin'), [
            'email' => DemoStudentSeeder::EMAIL,
            'password' => DemoStudentSeeder::PASSWORD,
        ])->assertRedirect(route('student.enrollments'));

        $this->assertAuthenticated('student');
    }

    public function test_an_unverified_student_with_the_right_password_is_not_counted_as_guessing(): void
    {
        $student = $this->studentWithPassword(['email_verified_at' => null]);
        Mail::fake();

        for ($attempt = 0; $attempt < 6; $attempt++) {
            $this->post(route('student.doLogin'), [
                'email' => 'mona@example.com',
                'password' => 'secret-password',
            ])->assertRedirect(route('student.enrollments'));
        }

        Mail::assertQueued(StudentVerifyEmail::class, 1);
        $this->assertAuthenticatedAs($student, 'student');
    }

    public function test_a_password_that_appears_in_a_breach_is_refused(): void
    {
        Mail::fake();

        $password = 'Another-Secret1';
        $suffix = strtoupper(substr(sha1($password), 5));

        // The service answers with every suffix that shares the five character
        // prefix, ours among them, plus one padded entry with a zero count.
        $this->fakeBreachService($suffix.':4218'."\r\n".str_repeat('0', 35).':0');

        $response = $this->post(route('student.doRegister'), [
            'name' => 'Nada Hassan',
            'email' => 'nada@example.com',
            'phone' => '01012345678',
            'password' => $password,
            'password_confirmation' => $password,
        ]);

        $response->assertSessionHasErrors([
            'password' => 'This password has appeared in a known data breach. Please choose a different one.',
        ]);
        $this->assertDatabaseCount('students', 0);
        Mail::assertNothingSent();
    }

    public function test_the_breach_check_asks_the_service_and_sends_only_a_hash_prefix(): void
    {
        Mail::fake();

        $this->fakeBreachService();

        $this->post(route('student.doRegister'), [
            'name' => 'Nada Hassan',
            'email' => 'nada@example.com',
            'phone' => '01012345678',
            'password' => 'Another-Secret1',
            'password_confirmation' => 'Another-Secret1',
        ])->assertRedirect(route('student.verification.notice'));

        $hash = strtoupper(sha1('Another-Secret1'));
        $prefix = substr($hash, 0, 5);

        // The request has to happen at all. A rule that threw before sending
        // used to fail open and accept every password while looking installed.
        Http::assertSent(function ($request) use ($prefix) {
            return $request->url() === 'https://api.pwnedpasswords.com/range/'.$prefix
                && $request->hasHeader('Add-Padding');
        });

        // And only the five character prefix leaves the machine.
        $sent = json_encode(Http::recorded()->map(function ($pair) {
            return [$pair[0]->url(), $pair[0]->headers(), $pair[0]->body()];
        })->all());

        $this->assertStringNotContainsString('Another-Secret1', $sent);
        $this->assertStringNotContainsString($hash, $sent);
        $this->assertStringNotContainsString(strtolower($hash), $sent);
    }

    public function test_a_password_is_accepted_when_the_breach_service_answers_with_an_error(): void
    {
        Mail::fake();

        Http::fake(['api.pwnedpasswords.com/*' => Http::response('', 503)]);

        $response = $this->post(route('student.doRegister'), [
            'name' => 'Nada Hassan',
            'email' => 'nada@example.com',
            'phone' => '01012345678',
            'password' => 'Another-Secret1',
            'password_confirmation' => 'Another-Secret1',
        ]);

        $response->assertRedirect(route('student.verification.notice'));
        $this->assertDatabaseHas('students', ['email' => 'nada@example.com']);
    }

    public function test_a_password_is_accepted_when_the_breach_service_cannot_be_reached(): void
    {
        Mail::fake();

        Http::fake([
            'api.pwnedpasswords.com/*' => function () {
                throw new ConnectionException('The breach service is unreachable.');
            },
        ]);

        $response = $this->post(route('student.doRegister'), [
            'name' => 'Nada Hassan',
            'email' => 'nada@example.com',
            'phone' => '01012345678',
            'password' => 'Another-Secret1',
            'password_confirmation' => 'Another-Secret1',
        ]);

        $response->assertRedirect(route('student.verification.notice'));
        $this->assertDatabaseHas('students', ['email' => 'nada@example.com']);
    }

    public function test_registration_refuses_an_address_that_belongs_to_a_trainer(): void
    {
        $this->fakeBreachService();
        Mail::fake();

        $this->trainerWithPassword();

        $response = $this->from(route('student.register'))->post(route('student.doRegister'), [
            'phone' => '01012345678',
            'name' => 'Rania Adel',
            'email' => 'trainer@learningacademy.test',
            'password' => 'Another-Secret1',
            'password_confirmation' => 'Another-Secret1',
        ]);

        $response->assertRedirect(route('student.register'));
        $response->assertSessionHasErrors(['email' => __('messages.student.trainer_account')]);

        // No second way in for that address, and no link sent for it.
        $this->assertDatabaseCount('students', 0);
        Mail::assertNothingSent();
    }

    public function test_registration_refuses_an_address_that_belongs_to_an_admin(): void
    {
        $this->fakeBreachService();
        Mail::fake();

        Admin::factory()->create(['email' => 'admin@learningacademy.test']);

        $response = $this->from(route('student.register'))->post(route('student.doRegister'), [
            'phone' => '01012345678',
            'name' => 'Rania Adel',
            'email' => 'admin@learningacademy.test',
            'password' => 'Another-Secret1',
            'password_confirmation' => 'Another-Secret1',
        ]);

        $response->assertSessionHasErrors(['email' => __('messages.student.admin_account')]);

        $this->assertDatabaseCount('students', 0);
        Mail::assertNothingSent();
    }

    public function test_a_student_can_still_register_with_an_address_nobody_else_uses(): void
    {
        $this->fakeBreachService();
        Mail::fake();

        $this->trainerWithPassword();
        Admin::factory()->create(['email' => 'admin@learningacademy.test']);

        $this->post(route('student.doRegister'), [
            'phone' => '01012345678',
            'name' => 'Rania Adel',
            'email' => 'rania@example.com',
            'password' => 'Another-Secret1',
            'password_confirmation' => 'Another-Secret1',
        ])->assertRedirect(route('student.verification.notice'));

        $this->assertDatabaseHas('students', ['email' => 'rania@example.com']);
        Mail::assertQueued(StudentVerifyEmail::class, function ($mail) {
            return $mail->hasTo('rania@example.com');
        });
    }

    public function test_student_login_points_a_trainer_at_the_trainer_login(): void
    {
        $this->trainerWithPassword('trainer@learningacademy.test', 'Trainer-Password1');

        // The state that was seen: a student row exists for the trainer's own
        // address with the same password, so the old answer was "verify your
        // email address first" for an address that was never a student's.
        Student::create([
            'name' => 'Trainer Account',
            'email' => 'trainer@learningacademy.test',
            'password' => Hash::make('Trainer-Password1'),
            'email_verified_at' => null,
        ]);

        $this->from(route('student.login'))->post(route('student.doLogin'), [
            'email' => 'trainer@learningacademy.test',
            'password' => 'Trainer-Password1',
        ])->assertSessionHasErrors(['email' => __('messages.student.trainer_account')]);

        $this->assertGuest('student');

        $this->get(route('student.login'))
            ->assertOk()
            ->assertSee(__('messages.student.trainer_account'))
            ->assertSee('Go to the trainer login')
            ->assertSee(route('trainer.login'), false)
            ->assertDontSee(__('messages.student.verify_first'));
    }

    public function test_student_login_points_an_admin_at_the_dashboard_login(): void
    {
        Admin::factory()->create([
            'email' => 'admin@learningacademy.test',
            'password' => Hash::make('Admin-Password1'),
        ]);

        $this->from(route('student.login'))->post(route('student.doLogin'), [
            'email' => 'admin@learningacademy.test',
            'password' => 'Admin-Password1',
        ])->assertSessionHasErrors(['email' => __('messages.student.admin_account')]);

        $this->assertGuest('student');

        $this->get(route('student.login'))
            ->assertOk()
            ->assertSee('Go to the dashboard login')
            ->assertSee(route('admin.login'), false);
    }

    public function test_a_wrong_password_does_not_say_which_kind_of_account_an_address_belongs_to(): void
    {
        $this->trainerWithPassword('trainer@learningacademy.test', 'Trainer-Password1');

        $staff = $this->from(route('student.login'))->post(route('student.doLogin'), [
            'email' => 'trainer@learningacademy.test',
            'password' => 'not-the-password',
        ]);
        $staffMessage = $staff->getSession()->get('errors')->first('email');

        $unknown = $this->from(route('student.login'))->post(route('student.doLogin'), [
            'email' => 'nobody@example.com',
            'password' => 'not-the-password',
        ]);
        $unknownMessage = $unknown->getSession()->get('errors')->first('email');

        // The same answer either way, so the form cannot be used to find out
        // which addresses have accounts, let alone which door one belongs to.
        $this->assertSame($unknownMessage, $staffMessage);
        $this->assertStringNotContainsStringIgnoringCase('trainer', $staffMessage);
        $this->assertStringNotContainsStringIgnoringCase('admin', $staffMessage);
    }

    private function trainerWithPassword(string $email = 'trainer@learningacademy.test', string $password = 'Trainer-Password1'): Trainer
    {
        $trainer = Trainer::factory()->create();
        $trainer->email = $email;
        $trainer->password = Hash::make($password);
        $trainer->save();

        return $trainer;
    }

    public function test_the_demo_student_can_sign_in(): void
    {
        $this->seed(DemoStudentSeeder::class);

        $response = $this->post(route('student.doLogin'), [
            'email' => DemoStudentSeeder::EMAIL,
            'password' => DemoStudentSeeder::PASSWORD,
        ]);

        $response->assertRedirect(route('student.enrollments'));
        $this->assertAuthenticated('student');
    }

    public function test_the_public_site_links_to_the_student_login(): void
    {
        $this->get(route('front.homepage'))
            ->assertOk()
            ->assertSee(route('student.login'));
    }

    private function studentWithPassword(array $attributes = []): Student
    {
        return Student::create(array_merge([
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
            'speciality' => 'Backend',
            'password' => Hash::make('secret-password'),
            'email_verified_at' => now(),
        ], $attributes));
    }
}
