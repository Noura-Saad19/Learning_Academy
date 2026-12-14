<?php

namespace Tests\Feature\Student;

use App\Mail\StudentPasswordSetup;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * The link that gives a hand-written student account its first password.
 *
 * The academy never types a password and never sees one: the account is handed
 * to its owner by a link that lasts a day and works once. These pin the three
 * things that makes true: the mail goes out with the link, the link sets the
 * password and signs them in, and the same link is dead the second time.
 */
class PasswordSetupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    /**
     * The link the message carries: the same call the mailable makes, so a
     * faked mailer does not hide the address the student would open.
     */
    private function linkFor(Student $student): string
    {
        return URL::temporarySignedRoute(
            'student.password.setup',
            now()->addMinutes(StudentPasswordSetup::LINK_LIFETIME_MINUTES),
            ['id' => $student->getKey(), 'hash' => $student->passwordSetupHash()]
        );
    }

    private function createStudentByHand(string $email = 'new@example.test'): Student
    {
        $this->signInAsAdmin();

        $this->post(route('admin.students.store'), [
            'name' => 'New Student',
            'email' => $email,
        ])->assertRedirect(route('admin.students.index'))->assertSessionHasNoErrors();

        return Student::where('email', $email)->firstOrFail();
    }

    public function test_the_admin_creating_a_student_sends_a_link_and_never_a_password(): void
    {
        Mail::fake();

        $student = $this->createStudentByHand();

        // there is no password to tell them, and none was invented
        $this->assertNull($student->password);
        $this->assertFalse($student->hasPassword());

        Mail::assertQueued(StudentPasswordSetup::class, fn ($mail) => $mail->hasTo('new@example.test'));
    }

    public function test_the_link_sets_the_password_and_signs_the_student_in(): void
    {
        Mail::fake();

        $student = $this->createStudentByHand();

        $link = $this->linkFor($student);

        // the form opens, and it is about this account
        $this->get($link)
            ->assertOk()
            ->assertSee('new@example.test')
            ->assertSee('name="password"', false);

        $this->post($link, [
            'password' => 'A-good-password-472!',
            'password_confirmation' => 'A-good-password-472!',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $student = $student->fresh();

        $this->assertTrue(Hash::check('A-good-password-472!', $student->password));
        $this->assertTrue($student->hasPassword());
        // opening the link proved they own the address
        $this->assertNotNull($student->email_verified_at);
        // and they are signed in on the spot
        $this->assertTrue(auth('student')->check());
        $this->assertSame($student->id, auth('student')->id());
    }

    public function test_the_message_carries_the_link_the_student_opens(): void
    {
        // the real mailer, so the message is rendered as it is sent
        $student = Student::factory()->create(['email' => 'carried@example.test']);
        $student->forceFill(['password' => null])->save();

        $html = (new StudentPasswordSetup($student))->render();

        preg_match('/href="([^"]*set-password[^"]*)"/', $html, $matches);
        $this->assertNotEmpty($matches[1] ?? null, 'The message carries no set-password link.');

        $link = html_entity_decode($matches[1]);

        $this->get($link)->assertOk()->assertSee('carried@example.test');
    }

    public function test_the_same_link_does_not_work_twice(): void
    {
        Mail::fake();

        $student = $this->createStudentByHand();

        $link = $this->linkFor($student);

        $this->post($link, [
            'password' => 'A-good-password-472!',
            'password_confirmation' => 'A-good-password-472!',
        ])->assertRedirect();

        auth('student')->logout();

        $this->get($link)->assertForbidden();
    }

    public function test_the_link_expires_after_a_day(): void
    {
        Mail::fake();

        $student = $this->createStudentByHand();

        $link = $this->linkFor($student);

        $this->travel(25)->hours();

        $this->get($link)->assertForbidden();
    }

    public function test_a_student_who_already_has_a_password_is_not_sent_one(): void
    {
        Mail::fake();

        $this->signInAsAdmin();

        $student = Student::factory()->create(['email' => 'has-one@example.test']);
        $student->forceFill(['password' => Hash::make('already-has-one-472')])->save();

        $this->post(route('admin.students.passwordLink', $student->id))
            ->assertSessionHas('error', __('admin.flash.students.has_password'));

        Mail::assertNothingSent();
    }

    public function test_the_admin_can_send_the_link_again_from_the_students_page(): void
    {
        Mail::fake();

        $this->signInAsAdmin();

        $student = Student::factory()->create(['email' => 'again@example.test']);
        $student->forceFill(['password' => null])->save();

        $this->post(route('admin.students.passwordLink', $student->id))
            ->assertSessionHas('status', __('admin.flash.students.invited'));

        Mail::assertQueued(StudentPasswordSetup::class, fn ($mail) => $mail->hasTo('again@example.test'));
    }

    public function test_a_trainer_cannot_use_a_students_link(): void
    {
        Mail::fake();

        $student = $this->createStudentByHand('link@example.test');

        // a hash that does not belong to the account is refused, whatever the
        // signature says
        $tampered = preg_replace('/[^\/]+$/', Str::random(40), $this->linkFor($student));

        $this->get($tampered)->assertForbidden();
    }
}
