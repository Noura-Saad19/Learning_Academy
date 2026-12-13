<?php

namespace Tests\Feature\Student;

use App\Http\Middleware\StudentAuth;
use App\Mail\StudentResetPassword;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * A student who has forgotten their password sets a new one from a link we
 * email them. The link is signed, expires, and stops working once it has been
 * used, and the request form answers the same way for every address.
 */
class StudentPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_the_login_page_offers_a_way_to_reset_a_forgotten_password(): void
    {
        $this->get(route('student.login'))
            ->assertOk()
            ->assertSee('Forgot your password?');
    }

    public function test_the_form_that_asks_for_the_address_renders(): void
    {
        $this->get(route('student.password.request'))
            ->assertOk()
            ->assertSee('Set a new password');
    }

    public function test_asking_for_a_link_emails_one(): void
    {
        Mail::fake();
        $student = $this->student();

        $response = $this->from(route('student.password.request'))
            ->post(route('student.password.email'), ['email' => 'mona@example.com']);

        $response->assertRedirect(route('student.password.request'));
        $response->assertSessionHas('status');

        Mail::assertQueued(StudentResetPassword::class, function ($mail) use ($student) {
            return $mail->hasTo('mona@example.com') && $mail->student->is($student);
        });
    }

    public function test_the_answer_does_not_say_whether_an_address_has_an_account(): void
    {
        Mail::fake();
        $this->student();

        $withAccount = $this->from(route('student.password.request'))
            ->post(route('student.password.email'), ['email' => 'mona@example.com']);

        $withoutAccount = $this->from(route('student.password.request'))
            ->post(route('student.password.email'), ['email' => 'nobody@example.com']);

        $this->assertSame(
            $withAccount->getSession()->get('status'),
            $withoutAccount->getSession()->get('status')
        );

        // and only the address that has an account got a link
        Mail::assertQueued(StudentResetPassword::class, 1);
    }

    public function test_an_address_that_was_only_ever_used_to_enroll_gets_no_link(): void
    {
        Mail::fake();

        // a row an enrolment request made: there is no password to replace
        Student::create(['name' => 'Mona', 'email' => 'mona@example.com']);

        $this->from(route('student.password.request'))
            ->post(route('student.password.email'), ['email' => 'mona@example.com'])
            ->assertSessionHas('status');

        Mail::assertNothingSent();
    }

    public function test_the_link_opens_the_form_that_asks_for_a_new_password(): void
    {
        $student = $this->student();

        $this->get($this->resetUrl($student))
            ->assertOk()
            ->assertSee('Choose a new password')
            ->assertSee('mona@example.com');
    }

    public function test_the_reset_form_uses_the_confirm_password_label_in_both_languages_and_one_toggle_per_field(): void
    {
        $student = $this->student();
        $url = $this->resetUrl($student);

        // Both words the page used to carry, in both languages: the label and
        // the placeholder of the confirmation field.
        foreach ([
            'en' => [
                'label' => 'Confirm password',
                'gone' => ['Type it again', 'Type the password again'],
            ],
            'ar' => [
                'label' => 'تأكيد كلمة المرور',
                'gone' => ['اكتبها مرة أخرى', 'اكتب كلمة المرور مرة أخرى'],
            ],
        ] as $locale => $expected) {
            $response = $this->withSession(['locale' => $locale])
                ->get($url)
                ->assertOk()
                ->assertSee($expected['label']);

            foreach ($expected['gone'] as $gone) {
                $response->assertDontSee($gone);
            }

            $html = $response->getContent();

            preg_match_all(
                '/<button\b(?=[^>]*\bclass="[^"]*\bpassword-toggle\b[^"]*")(?=[^>]*\bdata-target="([^"]+)")[^>]*>/s',
                $html,
                $toggleButtons
            );

            $togglesByField = array_count_values($toggleButtons[1] ?? []);
            $this->assertSame(1, $togglesByField['password'] ?? 0, 'The new-password field must have exactly one show-password toggle.');
            $this->assertSame(1, $togglesByField['password_confirmation'] ?? 0, 'The confirmation field must have exactly one show-password toggle.');
            $this->assertCount(2, $toggleButtons[0], 'The reset page must render exactly one toggle for each password field.');
        }
    }

    public function test_a_new_password_is_saved_and_the_student_is_signed_in(): void
    {
        $this->fakeBreachService();
        $student = $this->student();

        $response = $this->post($this->resetUrl($student), [
            'password' => 'Brand-New-Secret1',
            'password_confirmation' => 'Brand-New-Secret1',
        ]);

        $response->assertRedirect(route('student.enrollments'));
        $this->assertAuthenticatedAs($student->fresh(), 'student');
        $this->assertTrue(Hash::check('Brand-New-Secret1', $student->fresh()->password));

        // and it is the password the login form takes from now on
        $this->post(route('student.logout'));

        $this->post(route('student.doLogin'), [
            'email' => 'mona@example.com',
            'password' => 'Brand-New-Secret1',
        ])->assertRedirect(route('student.enrollments'));
    }

    public function test_the_old_password_no_longer_works(): void
    {
        $this->fakeBreachService();
        $student = $this->student();

        $this->post($this->resetUrl($student), [
            'password' => 'Brand-New-Secret1',
            'password_confirmation' => 'Brand-New-Secret1',
        ]);

        $this->post(route('student.logout'));

        $this->from(route('student.login'))->post(route('student.doLogin'), [
            'email' => 'mona@example.com',
            'password' => 'secret-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest('student');
    }

    public function test_a_link_works_once(): void
    {
        $this->fakeBreachService();
        $student = $this->student();
        $url = $this->resetUrl($student);

        $this->post($url, [
            'password' => 'Brand-New-Secret1',
            'password_confirmation' => 'Brand-New-Secret1',
        ])->assertRedirect(route('student.enrollments'));

        $this->post($url, [
            'password' => 'Second-Attempt1',
            'password_confirmation' => 'Second-Attempt1',
        ])->assertForbidden();

        $this->assertTrue(Hash::check('Brand-New-Secret1', $student->fresh()->password));
    }

    public function test_an_expired_link_is_refused(): void
    {
        $student = $this->student();

        $url = URL::temporarySignedRoute('student.password.reset', now()->subMinute(), [
            'id' => $student->id,
            'hash' => $student->passwordResetHash(),
        ]);

        $this->get($url)->assertForbidden();
        $this->assertTrue(Hash::check('secret-password', $student->fresh()->password));
    }

    public function test_a_link_that_was_edited_is_refused(): void
    {
        $student = $this->student();

        $this->get($this->resetUrl($student).'&extra=1')->assertForbidden();
    }

    public function test_a_link_built_for_another_account_is_refused(): void
    {
        $student = $this->student();
        $other = Student::create([
            'name' => 'Nada',
            'email' => 'nada@example.com',
            'password' => Hash::make('another-secret'),
        ]);

        $url = URL::temporarySignedRoute('student.password.reset', now()->addMinutes(60), [
            'id' => $student->id,
            'hash' => $other->passwordResetHash(),
        ]);

        $this->get($url)->assertForbidden();
    }

    public function test_a_new_password_has_to_hold_up_to_guessing(): void
    {
        $this->fakeBreachService();
        $student = $this->student();

        $response = $this->from($this->resetUrl($student))->post($this->resetUrl($student), [
            'password' => 'short',
            'password_confirmation' => 'short',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('secret-password', $student->fresh()->password));
    }

    public function test_asking_for_links_over_and_over_is_refused_with_words(): void
    {
        Mail::fake();
        $this->student();

        for ($attempt = 0; $attempt < 3; $attempt++) {
            $this->from(route('student.password.request'))
                ->post(route('student.password.email'), ['email' => 'mona@example.com'])
                ->assertSessionHasNoErrors();
        }

        $response = $this->from(route('student.password.request'))
            ->post(route('student.password.email'), ['email' => 'mona@example.com']);

        $response->assertSessionHasErrors('form');
        $this->assertStringContainsString(
            'Too many requests',
            session('errors')->first('form')
        );

        // three links went out, and the fourth ask sent nothing
        Mail::assertQueued(StudentResetPassword::class, 3);
    }

    public function test_a_reset_signs_out_a_session_that_was_opened_with_the_old_password(): void
    {
        $student = $this->student();
        $oldPasswordHash = $student->password;

        // a session opened with the old password, on another device
        $this->actingAs($student, 'student')
            ->withSession([StudentAuth::SESSION_PASSWORD => $oldPasswordHash])
            ->get(route('student.enrollments'))
            ->assertOk();

        // the password is changed from somewhere else
        $student->password = Hash::make('Changed-Elsewhere1');
        $student->save();

        $response = $this->actingAs($student->fresh(), 'student')
            ->withSession([StudentAuth::SESSION_PASSWORD => $oldPasswordHash])
            ->get(route('student.enrollments'));

        $response->assertRedirect(route('student.login'));
        $this->assertGuest('student');
    }

    public function test_a_student_who_never_confirmed_their_address_confirms_it_by_resetting(): void
    {
        $this->fakeBreachService();
        $student = $this->student(['email_verified_at' => null]);

        $this->post($this->resetUrl($student), [
            'password' => 'Brand-New-Secret1',
            'password_confirmation' => 'Brand-New-Secret1',
        ])->assertRedirect(route('student.enrollments'));

        // opening the link proved they own the address
        $this->assertTrue($student->fresh()->hasVerifiedEmail());
    }

    private function student(array $attributes = []): Student
    {
        return Student::create(array_merge([
            'name' => 'Mona',
            'email' => 'mona@example.com',
            'password' => Hash::make('secret-password'),
            'email_verified_at' => now(),
        ], $attributes));
    }

    private function resetUrl(Student $student): string
    {
        return URL::temporarySignedRoute('student.password.reset', now()->addMinutes(60), [
            'id' => $student->id,
            'hash' => $student->passwordResetHash(),
        ]);
    }
}
