<?php

namespace Tests\Feature\Student;

use App\Models\Student;
use Database\Seeders\DemoStudentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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

    public function test_a_new_student_registers_and_is_signed_in(): void
    {
        $response = $this->post(route('student.doRegister'), [
            'name' => 'Nada Hassan',
            'email' => 'nada@example.com',
            'password' => 'another-secret',
            'password_confirmation' => 'another-secret',
        ]);

        $student = Student::where('email', 'nada@example.com')->firstOrFail();

        $response->assertRedirect(route('student.enrollments'));
        $this->assertAuthenticatedAs($student, 'student');
        $this->assertSame('Nada Hassan', $student->name);
        $this->assertTrue(Hash::check('another-secret', $student->password));
    }

    public function test_registering_claims_an_enrolled_email_instead_of_creating_a_second_student(): void
    {
        $student = Student::create(['name' => 'Mona', 'email' => 'mona@example.com']);

        $response = $this->post(route('student.doRegister'), [
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
            'password' => 'another-secret',
            'password_confirmation' => 'another-secret',
        ]);

        $response->assertRedirect(route('student.enrollments'));
        $this->assertSame(1, Student::count());
        $this->assertAuthenticatedAs($student, 'student');

        $student->refresh();
        $this->assertTrue(Hash::check('another-secret', $student->password));
        $this->assertSame('Mona', $student->name);
    }

    public function test_registering_with_an_email_that_already_has_an_account_is_refused(): void
    {
        $student = $this->studentWithPassword();

        $response = $this->from(route('student.register'))->post(route('student.doRegister'), [
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
            'password' => 'another-secret',
            'password_confirmation' => 'another-secret',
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
        ], $attributes));
    }
}
