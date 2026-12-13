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
            'password' => 'First-Password1',
            'password_confirmation' => 'First-Password1',
        ]);

        $this->post(route('student.doRegister'), [
            'name' => 'Mona',
            'email' => 'mona@example.com',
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

    public function test_the_page_names_the_address_the_link_was_sent_to(): void
    {
        Mail::fake();

        $this->register('mona@example.com');

        $sentence = $this->sentenceOnTheVerificationPage();

        $this->assertStringContainsString('mona@example.com', $sentence);
        $this->assertStringNotContainsString(__('student.verify.unknown_email'), $sentence);
    }

    public function test_a_new_link_puts_its_address_on_the_page(): void
    {
        Mail::fake();

        $this->unverifiedStudent();

        $this->from(route('student.verification.notice'))
            ->post(route('student.verification.send'), [
                'email' => 'mona@example.com',
                'password' => 'secret-password',
            ])->assertSessionHasNoErrors();

        $this->assertStringContainsString('mona@example.com', $this->sentenceOnTheVerificationPage());
    }

    public function test_the_sentence_has_no_gap_and_no_doubled_full_stop(): void
    {
        Mail::fake();

        $this->register('mona@example.com');

        // The whole sentence is compared, so an empty placeholder, a missing
        // space or a second full stop fails here instead of being read past.
        $this->assertSame(
            'We sent a link to mona@example.com. Open it to confirm the address. The link works for 24 hours.',
            $this->sentenceOnTheVerificationPage()
        );
    }

    public function test_another_forms_old_input_does_not_fill_the_resend_field(): void
    {
        // The trainer sign-in hands its own address back to the form that sent
        // it. This page must not pick that address up as its own.
        $this->from(route('admin.login'))
            ->post(route('admin.doLogin'), [
                'email' => 'trainer@learningacademy.test',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');

        $response = $this->get(route('student.verification.notice'))->assertOk();

        $response->assertDontSee('trainer@learningacademy.test');

        $this->assertSame(1, preg_match('/name="email"[^>]*value="([^"]*)"/', $response->getContent(), $match));
        $this->assertSame('', $match[1]);
    }

    public function test_a_signed_in_student_sees_their_own_address(): void
    {
        $student = $this->unverifiedStudent();

        $this->actingAs($student, 'student');

        $this->assertStringContainsString('mona@example.com', $this->sentenceOnTheVerificationPage());
    }

    private function register(string $email): void
    {
        $this->post(route('student.doRegister'), [
            'name' => 'Mona',
            'email' => $email,
            'password' => 'Secret-Password1',
            'password_confirmation' => 'Secret-Password1',
        ])->assertRedirect(route('student.verification.notice'));

        // Registration also flashes a status line that names the address, so it
        // is read once and left behind before the sentence is looked at.
        $this->get(route('student.verification.notice'))->assertOk();
    }

    /**
     * The sentence the page opens with, with its markup taken out.
     */
    private function sentenceOnTheVerificationPage(): string
    {
        $html = $this->get(route('student.verification.notice'))->assertOk()->getContent();

        $this->assertSame(
            1,
            preg_match('/<p class="text-center mb-4">(.*?)<\/p>/s', $html, $match),
            'the sentence paragraph is on the page'
        );

        return trim(preg_replace('/\s+/', ' ', strip_tags($match[1])));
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
