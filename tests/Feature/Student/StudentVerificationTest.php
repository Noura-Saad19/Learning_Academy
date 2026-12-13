<?php

namespace Tests\Feature\Student;

use App\Mail\StudentVerifyEmail;
use App\Models\Course;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class StudentVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_the_verification_link_confirms_the_address_and_signs_the_student_in(): void
    {
        $student = $this->unverifiedStudent();

        $response = $this->get($this->verificationUrl($student));

        $response->assertRedirect(route('student.enrollments'));
        $this->assertAuthenticatedAs($student, 'student');
        $this->assertTrue($student->fresh()->hasVerifiedEmail());
    }

    public function test_a_link_with_a_changed_signature_is_refused(): void
    {
        $student = $this->unverifiedStudent();

        $response = $this->get($this->verificationUrl($student).'&extra=1');

        $response->assertForbidden();
        $this->assertFalse($student->fresh()->hasVerifiedEmail());
        $this->assertGuest('student');
    }

    public function test_a_link_carrying_the_hash_of_another_address_is_refused(): void
    {
        $student = $this->unverifiedStudent();

        $url = URL::temporarySignedRoute('student.verification.verify', now()->addMinutes(60), [
            'id' => $student->id,
            'hash' => sha1('someone-else@example.com'),
        ]);

        $this->get($url)->assertForbidden();
        $this->assertFalse($student->fresh()->hasVerifiedEmail());
        $this->assertGuest('student');
    }

    public function test_an_expired_link_is_refused(): void
    {
        $student = $this->unverifiedStudent();

        $url = URL::temporarySignedRoute('student.verification.verify', now()->subMinute(), [
            'id' => $student->id,
            'hash' => sha1($student->email),
        ]);

        $this->get($url)->assertForbidden();
        $this->assertFalse($student->fresh()->hasVerifiedEmail());
    }

    public function test_an_unverified_student_cannot_sign_in(): void
    {
        $this->unverifiedStudent();

        $response = $this->from(route('student.login'))->post(route('student.doLogin'), [
            'email' => 'mona@example.com',
            'password' => 'secret-password',
        ]);

        $response->assertRedirect(route('student.login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest('student');
    }

    public function test_an_unverified_student_is_sent_to_the_verification_page(): void
    {
        $student = $this->unverifiedStudent();

        $this->actingAs($student, 'student')
            ->get(route('student.enrollments'))
            ->assertRedirect(route('student.verification.notice'));
    }

    public function test_verifying_after_registering_on_an_enrolled_email_shows_the_request(): void
    {

        $this->fakeBreachService();
        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $student = Student::create(['name' => 'Mona', 'email' => 'mona@example.com']);
        $student->courses()->attach($course->id, ['status' => 'pending']);

        Mail::fake();

        $this->post(route('student.doRegister'), [
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
            'phone' => '01012345678',
            'password' => 'Another-Secret1',
            'password_confirmation' => 'Another-Secret1',
        ])->assertRedirect(route('student.verification.notice'));

        // Nothing on the row is readable before the address is proven.
        $this->actingAs($student->fresh(), 'student')
            ->get(route('student.enrollments'))
            ->assertRedirect(route('student.verification.notice'));

        $this->get($this->verificationUrl($student->fresh()))
            ->assertRedirect(route('student.enrollments'));

        $this->get(route('student.enrollments'))
            ->assertOk()
            ->assertSee('Laravel From Scratch');
    }

    public function test_registering_again_replaces_the_password_of_an_unverified_row(): void
    {

        $this->fakeBreachService();
        Mail::fake();

        $this->post(route('student.doRegister'), [
            'name' => 'Mona',
            'email' => 'mona@example.com',
            'phone' => '01012345678',
            'password' => 'First-Password1',
            'password_confirmation' => 'First-Password1',
        ]);

        $this->post(route('student.doRegister'), [
            'name' => 'Mona',
            'email' => 'mona@example.com',
            'phone' => '01012345678',
            'password' => 'Second-Password1',
            'password_confirmation' => 'Second-Password1',
        ]);

        $this->assertSame(1, Student::count());
        $student = Student::first();
        $this->assertFalse(Hash::check('First-Password1', $student->password));
        $this->assertTrue(Hash::check('Second-Password1', $student->password));
    }

    public function test_a_new_link_is_sent_only_when_the_password_matches(): void
    {
        Mail::fake();

        $this->unverifiedStudent();

        $this->post(route('student.verification.send'), [
            'email' => 'mona@example.com',
            'password' => 'not-the-password',
        ])->assertSessionHasNoErrors();

        Mail::assertNothingSent();

        $this->post(route('student.verification.send'), [
            'email' => 'mona@example.com',
            'password' => 'secret-password',
        ])->assertSessionHasNoErrors();

        Mail::assertSent(StudentVerifyEmail::class, 1);
    }

    public function test_no_new_link_is_sent_to_an_already_verified_account(): void
    {
        Mail::fake();

        $this->unverifiedStudent(['email_verified_at' => now()]);

        $this->post(route('student.verification.send'), [
            'email' => 'mona@example.com',
            'password' => 'secret-password',
        ]);

        Mail::assertNothingSent();
    }

    public function test_the_verification_page_renders(): void
    {
        $this->get(route('student.verification.notice'))
            ->assertOk()
            ->assertSee('Check your inbox')
            ->assertSee('Send a new link');
    }

    private function unverifiedStudent(array $attributes = []): Student
    {
        return Student::create(array_merge([
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
            'speciality' => 'Backend',
            'password' => Hash::make('secret-password'),
            'email_verified_at' => null,
        ], $attributes));
    }

    private function verificationUrl(Student $student): string
    {
        return URL::temporarySignedRoute('student.verification.verify', now()->addMinutes(60), [
            'id' => $student->id,
            'hash' => sha1($student->email),
        ]);
    }
}
