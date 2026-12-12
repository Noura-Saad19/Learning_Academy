<?php

namespace Tests\Feature\Student;

use App\Mail\StudentVerifyEmail;
use App\Models\Student;
use Database\Seeders\DemoStudentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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

        $response = $this->get(route('student.logout'));

        $response->assertRedirect(route('student.login'));
        $this->assertGuest('student');
    }

    public function test_a_new_student_registers_and_is_sent_a_verification_link(): void
    {
        Mail::fake();

        $response = $this->post(route('student.doRegister'), [
            'name' => 'Nada Hassan',
            'email' => 'nada@example.com',
            'password' => 'Another-Secret1',
            'password_confirmation' => 'Another-Secret1',
        ]);

        $student = Student::where('email', 'nada@example.com')->firstOrFail();

        $response->assertRedirect(route('student.verification.notice'));
        $this->assertGuest('student');
        $this->assertSame('Nada Hassan', $student->name);
        $this->assertTrue(Hash::check('Another-Secret1', $student->password));
        $this->assertFalse($student->hasVerifiedEmail());
        Mail::assertSent(StudentVerifyEmail::class, function ($mail) {
            return $mail->hasTo('nada@example.com');
        });
    }

    public function test_registering_takes_over_an_enrolled_email_without_creating_a_second_student(): void
    {
        Mail::fake();

        $student = Student::create(['name' => 'Mona', 'email' => 'mona@example.com']);

        $response = $this->post(route('student.doRegister'), [
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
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
        $student = $this->studentWithPassword();

        $response = $this->from(route('student.register'))->post(route('student.doRegister'), [
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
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
        $response = $this->post(route('student.doRegister'), [
            'name' => '',
            'email' => 'not-an-email',
            'password' => 'short',
            'password_confirmation' => 'different',
        ]);

        $response->assertSessionHasErrors(['name', 'email', 'password']);
        $this->assertDatabaseCount('students', 0);
    }

    public function test_a_new_password_must_hold_up_to_guessing(): void
    {
        Mail::fake();

        $response = $this->post(route('student.doRegister'), [
            'name' => 'Nada Hassan',
            'email' => 'nada@example.com',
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
        $this->get(route('student.logout'));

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
        $this->studentWithPassword(['email_verified_at' => null]);

        for ($attempt = 0; $attempt < 6; $attempt++) {
            $this->post(route('student.doLogin'), [
                'email' => 'mona@example.com',
                'password' => 'secret-password',
            ])->assertSessionHasErrors([
                'email' => 'Verify your email address first. We can send you a new link.',
            ]);
        }

        $this->assertGuest('student');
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
