<?php

namespace Tests\Feature\Trainer;

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\Admin;
use App\Models\Course;
use App\Models\Student;
use App\Models\Trainer;
use App\Notifications\EnrollmentDecided;
use App\Notifications\TrainerResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TrainerWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    private const ORIGINAL = 'midnight-academy-472';
    private const CHANGED = 'Paper-Lantern-592';

    public function test_the_login_rotates_session_id_and_authenticates_only_the_trainer_guard(): void
    {
        $trainer = $this->trainer();
        $this->get('/trainer/login')->assertOk()->assertSee('Trainer sign in');
        $session = session()->getId();

        $this->signIn($trainer);

        $this->assertNotSame($session, session()->getId());
        $this->assertAuthenticatedAs($trainer, 'trainer');
        $this->assertGuest('admin');
        $this->assertGuest('student');
        $this->get('/trainer')->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertSee($trainer->name);
    }

    public function test_a_signed_in_trainer_is_sent_to_the_workspace_instead_of_the_sign_in_form(): void
    {
        $trainer = $this->trainer();
        $this->signIn($trainer);

        $this->get('/trainer/login')->assertRedirect('/trainer');
        $this->post('/trainer/login', ['email' => $trainer->email, 'password' => 'not-correct'])
            ->assertRedirect('/trainer');

        $this->assertAuthenticatedAs($trainer, 'trainer');
    }

    public function test_no_public_registration_and_no_sign_in_for_a_legacy_or_unactivated_trainer(): void
    {
        $trainer = Trainer::factory()->create();
        $this->get('/trainer/register')->assertNotFound();
        $this->get('/trainer')->assertRedirect('/trainer/login');
        $this->getJson('/trainer')->assertUnauthorized();
        $this->post('/trainer/login', ['email' => 'new@example.test', 'password' => self::ORIGINAL])->assertSessionHasErrors('email');
        $trainer->email = 'new@example.test';
        $trainer->save();
        $this->post('/trainer/login', ['email' => $trainer->email, 'password' => self::ORIGINAL])->assertSessionHasErrors('email');
        $this->assertGuest('trainer');
    }

    public function test_five_failed_logins_lock_the_email_and_ip_even_if_the_email_case_changes(): void
    {
        $trainer = $this->trainer('coach@example.test');
        for ($i = 0; $i < 5; $i++) {
            $this->from('/trainer/login')->post('/trainer/login', ['email' => $trainer->email, 'password' => 'not-correct'])->assertSessionHasErrors('email');
        }
        $this->post('/trainer/login', ['email' => strtoupper($trainer->email), 'password' => self::ORIGINAL])
            ->assertSessionHasErrors(['email' => 'Too many failed sign-in attempts. Please wait 15 minutes and try again.']);
        $this->assertGuest('trainer');
        $this->travel(16)->minutes();
        $this->signIn($trainer);
        $this->assertAuthenticatedAs($trainer, 'trainer');
    }

    public function test_a_trainer_cannot_enter_the_admin_or_student_areas(): void
    {
        $other = $this->trainer();
        $this->signIn($this->trainer());
        $this->get('/dashboard')->assertRedirect('/dashboard/login');
        $this->get('/dashboard/requests')->assertRedirect('/dashboard/login');
        $this->get('/dashboard/trainers/edit/'.$other->id)->assertRedirect('/dashboard/login');
        $this->post('/dashboard/trainers/update', ['id' => $other->id, 'name' => 'New name'])->assertRedirect('/dashboard/login');
        $this->post('/dashboard/students/1/courses/1/approve')->assertRedirect('/dashboard/login');
        $this->get('/student/enrollments')->assertRedirect('/student/login');
    }

    public function test_an_admin_session_does_not_grant_trainer_access(): void
    {
        $this->actingAs(Admin::factory()->create(), 'admin');
        $this->get('/trainer')->assertRedirect('/trainer/login');
        $this->patch('/trainer/profile', ['name' => 'Not a trainer'])->assertRedirect('/trainer/login');
    }

    public function test_the_dashboard_counts_and_roster_only_include_the_signed_in_trainers_courses(): void
    {
        $trainer = $this->trainer();
        $own = Course::factory()->for($trainer)->create(['name' => 'Own course']);
        $other = Course::factory()->create(['name' => 'Other private course']);
        $this->enroll($own, 'Approved own student', 'approve');
        $this->enroll($own, 'Pending own student', 'pending');
        $this->enroll($own, 'Rejected own student', 'reject');
        $this->enroll($other, 'Other approved student', 'approve');
        $this->enroll($other, 'Other pending student', 'pending');
        $this->signIn($trainer);

        $this->get('/trainer')->assertOk()->assertSee('Own course')->assertSee('Pending own student')
            ->assertDontSee('Other private course')->assertDontSee('Other pending student')->assertDontSee('Rejected own student')
            ->assertViewHas('enrolledCount', 1)
            ->assertViewHas('courses', fn ($courses) => $courses->total() === 1 && $courses->first()->enrolled_count === 1 && $courses->first()->pending_count === 1)
            ->assertViewHas('requests', fn ($requests) => $requests->total() === 1);
        $this->get('/trainer/courses/'.$own->id)->assertOk()->assertSee('Approved own student')
            ->assertDontSee('Pending own student')->assertDontSee('Rejected own student')->assertDontSee('Other approved student');
        $this->get('/trainer/courses/'.$other->id)->assertNotFound();
        $this->get('/trainer/courses/99999999999999999999')->assertNotFound();
    }

    public function test_foreign_course_and_student_ids_and_nonexistent_pairs_cannot_be_used_to_decide(): void
    {
        Mail::fake();
        $trainer = $this->trainer();
        $own = Course::factory()->for($trainer)->create();
        $other = Course::factory()->create();
        $student = $this->enroll($other, 'Other request', 'pending');
        $this->signIn($trainer);

        $this->post($this->decisionUrl($other, $student), ['decision' => 'approve'])->assertNotFound();
        $this->post($this->decisionUrl($own, $student), ['decision' => 'reject'])->assertNotFound();
        $this->assertDatabaseHas('course_student', ['course_id' => $other->id, 'student_id' => $student->id, 'status' => 'pending']);
        Mail::assertNothingSent();
    }

    public function test_a_trainer_can_approve_and_reject_own_requests_but_cannot_reverse_or_email_twice(): void
    {
        Mail::fake();
        Notification::fake();
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $approve = $this->enroll($course, 'Approve student', 'pending');
        $reject = $this->enroll($course, 'Reject student', 'pending');
        $this->signIn($trainer);

        $this->post($this->decisionUrl($course, $approve), ['decision' => 'later'])->assertSessionHasErrors('decision');
        $this->post($this->decisionUrl($course, $approve), ['decision' => 'approve'])->assertRedirect('/trainer#requests');
        $this->post($this->decisionUrl($course, $approve), ['decision' => 'approve'])->assertSessionHas('status', 'That request has already been answered.');
        $this->post($this->decisionUrl($course, $approve), ['decision' => 'reject'])->assertSessionHas('status', 'That request has already been answered.');
        $this->post($this->decisionUrl($course, $reject), ['decision' => 'reject'])->assertRedirect('/trainer#requests');
        $this->assertDatabaseHas('course_student', ['student_id' => $approve->id, 'course_id' => $course->id, 'status' => 'approve']);
        $this->assertDatabaseHas('course_student', ['student_id' => $reject->id, 'course_id' => $course->id, 'status' => 'reject']);
        Notification::assertSentTo($approve, EnrollmentDecided::class, fn ($notification) => $notification->status === 'approve');
        Notification::assertSentTo($reject, EnrollmentDecided::class, fn ($notification) => $notification->status === 'reject');
        Notification::assertSentToTimes($approve, EnrollmentDecided::class, 1);
        $this->get('/trainer')->assertViewHas('enrolledCount', 1)->assertViewHas('requests', fn ($requests) => $requests->total() === 0);
    }

    public function test_profile_uses_the_signed_in_identity_and_reencodes_a_safe_photo(): void
    {
        Storage::fake('uploads');
        $trainer = $this->trainer();
        $foreign = $this->trainer();
        $this->signIn($trainer);
        $details = ['name' => 'Updated trainer', 'phone' => '+20 1234567', 'speciality' => 'Laravel'];
        $this->get('/trainer/profile/'.$foreign->id)->assertNotFound();
        $this->patch('/trainer/profile/'.$foreign->id, $details)->assertNotFound();
        $this->patch('/trainer/profile', $details + ['id' => $foreign->id, 'email' => $foreign->email, 'password' => self::CHANGED])
            ->assertSessionHasErrors(['id', 'email', 'password']);
        $this->patch('/trainer/profile', $details + ['photo' => UploadedFile::fake()->create('fake.jpg', 20, 'text/plain')])
            ->assertSessionHasErrors('photo');
        $photoBefore = $trainer->img;
        $this->assertSame($photoBefore, $trainer->fresh()->img);
        Storage::disk('uploads')->put('trainers/'.$photoBefore, 'legacy shared asset');
        $this->patch('/trainer/profile', $details + ['photo' => UploadedFile::fake()->image('portrait.png', 40, 30)])
            ->assertRedirect('/trainer/profile');
        $photo = $trainer->fresh()->img;
        $this->assertMatchesRegularExpression('/^trainer-'.$trainer->id.'-[a-f0-9-]{36}\.jpg$/', $photo);
        $this->assertSame(IMAGETYPE_JPEG, getimagesizefromstring(Storage::disk('uploads')->get('trainers/'.$photo))[2]);
        Storage::disk('uploads')->assertExists('trainers/'.$photoBefore);
        $this->assertSame('Updated trainer', $trainer->fresh()->name);
        $this->assertSame($foreign->name, $foreign->fresh()->name);
        $this->assertTrue(Hash::check(self::ORIGINAL, $trainer->fresh()->password));
    }

    public function test_a_password_change_checks_current_password_hashes_the_new_one_and_revokes_old_sessions_and_links(): void
    {
        $trainer = $this->trainer();
        $broker = Password::broker('trainers');
        $token = $broker->createToken($trainer);
        $this->signIn($trainer);
        $oldFingerprint = session()->get('trainer.password_fingerprint');
        $oldSession = session()->getId();
        $this->from('/trainer/profile')->post('/trainer/profile/password', $this->passwordFields() + ['current_password' => 'wrong'])
            ->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check(self::ORIGINAL, $trainer->fresh()->password));

        $this->post('/trainer/profile/password', $this->passwordFields() + ['current_password' => self::ORIGINAL])
            ->assertRedirect('/trainer/profile');
        $this->assertNotSame($oldSession, session()->getId());
        $this->assertTrue(Hash::check(self::CHANGED, $trainer->fresh()->password));
        $this->assertFalse($broker->tokenExists($trainer->fresh(), $token));
        Auth::forgetGuards();
        $this->get('/trainer/profile')->assertOk();
        $this->withSession(['trainer.password_fingerprint' => $oldFingerprint])->get('/trainer')->assertRedirect('/trainer/login');
        $this->assertGuest('trainer');
    }

    public function test_password_email_links_use_the_configured_origin_and_tokens_are_single_use_and_guard_specific(): void
    {
        Notification::fake();
        config(['app.url' => 'https://academy.example.test']);
        $trainer = $this->trainer('reset@example.test');
        $this->post('/trainer/forgot-password', ['email' => 'absent@example.test'])->assertSessionHas('status', 'If that trainer address is registered, a password link will be sent.');
        Notification::assertNothingSent();
        $this->post('/trainer/forgot-password', ['email' => strtoupper($trainer->email)])->assertSessionHas('status', 'If that trainer address is registered, a password link will be sent.');
        $notification = Notification::sent($trainer, TrainerResetPassword::class)->sole();
        $link = $notification->toMail($trainer)->url;
        $this->assertStringStartsWith('https://academy.example.test/trainer/reset-password/', $link);
        $path = substr($link, strlen('https://academy.example.test'));
        $this->get($path)->assertHeader('Referrer-Policy', 'no-referrer')->assertRedirect('/trainer/reset-password');
        $this->get('/trainer/reset-password')->assertOk()->assertDontSee($trainer->email);
        $this->post('/trainer/reset-password', $this->passwordFields())->assertRedirect('/trainer/login');
        $this->assertTrue(Hash::check(self::CHANGED, $trainer->fresh()->password));
        $this->assertGuest('trainer');
        $this->get($path)->assertRedirect('/trainer/reset-password');
        $this->post('/trainer/reset-password', $this->passwordFields('Another-Academy-Password1'))->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check(self::CHANGED, $trainer->fresh()->password));
        $this->assertDatabaseCount('trainer_password_resets', 0);
    }

    public function test_password_reset_expires_and_cannot_be_transferred_to_a_different_trainers_email(): void
    {
        $trainer = $this->trainer();
        $other = $this->trainer();
        $token = Password::broker('trainers')->createToken($trainer);
        $this->get('/trainer/reset-password/'.$token.'?email='.$other->email)->assertRedirect('/trainer/reset-password');
        $this->post('/trainer/reset-password', $this->passwordFields())->assertSessionHasErrors('email');
        $this->travel(31)->minutes();
        $this->get('/trainer/reset-password/'.$token.'?email='.$trainer->email)->assertRedirect('/trainer/reset-password');
        $this->post('/trainer/reset-password', $this->passwordFields())->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check(self::ORIGINAL, $trainer->fresh()->password));
        $this->assertTrue(Hash::check(self::ORIGINAL, $other->fresh()->password));
    }

    public function test_admin_can_link_an_existing_trainer_once_and_the_trainer_sets_their_own_first_password(): void
    {
        $trainer = Trainer::factory()->create();
        $foreign = Trainer::factory()->create();
        $this->artisan('academy:trainer-email', ['trainer' => $trainer->id, 'email' => 'Trainer@Example.test'])->assertExitCode(0);
        $this->artisan('academy:trainer-email', ['trainer' => $trainer->id, 'email' => 'trainer@example.test'])->assertExitCode(0);
        $this->artisan('academy:trainer-email', ['trainer' => $foreign->id, 'email' => 'trainer@example.test'])->assertExitCode(1);
        $this->artisan('academy:trainer-email', ['trainer' => $trainer->id, 'email' => 'other@example.test'])->assertExitCode(1);
        $trainer->refresh();
        $this->assertNull($trainer->password);
        $this->assertSame('trainer@example.test', $trainer->email);
        $token = Password::broker('trainers')->createToken($trainer);
        $this->get('/trainer/reset-password/'.$token.'?email='.$trainer->email)->assertRedirect('/trainer/reset-password');
        $this->post('/trainer/reset-password', $this->passwordFields())->assertRedirect('/trainer/login');
        $this->signIn($trainer, self::CHANGED);
        $this->get('/trainer')->assertOk();
    }

    public function test_logout_is_post_only_and_clears_the_session(): void
    {
        $this->signIn($this->trainer());
        $this->get('/trainer/logout')->assertStatus(405);
        $id = session()->getId();
        $csrf = session()->token();
        $this->post('/trainer/logout')->assertRedirect('/trainer/login');
        $this->assertNotSame($id, session()->getId());
        $this->assertNotSame($csrf, session()->token());
        $this->assertGuest('trainer');
        $this->get('/trainer')->assertRedirect('/trainer/login');
    }

    public function test_csrf_is_enforced_for_trainer_mutations(): void
    {
        // Laravel normally bypasses CSRF for its feature-test environment.
        // A post without its token is refused. Since the site-wide session
        // handling the answer is a redirect with a message rather than the
        // framework's bare 419 page; what has to hold is that the request never
        // reaches the route and nothing is written.
        $trainer = $this->trainer();
        $this->signIn($trainer);

        $this->app->bind(VerifyCsrfToken::class, function ($app) {
            return new class($app, $app['encrypter']) extends VerifyCsrfToken {
                protected function runningUnitTests()
                {
                    return false;
                }
            };
        });

        $this->post('/trainer/logout')->assertStatus(302);
        $this->post('/trainer/courses/1/requests/1', ['decision' => 'approve'])->assertStatus(302);
        $this->patch('/trainer/profile', ['name' => 'Not saved'])->assertStatus(302);
        $this->post('/trainer/profile/password', $this->passwordFields())->assertStatus(302);

        $this->assertAuthenticatedAs($trainer, 'trainer');
        $this->assertNotSame('Not saved', $trainer->fresh()->name);
        $this->post('/trainer/logout', ['_token' => session()->token()])->assertRedirect('/trainer/login');
    }

    public function test_a_trainer_can_narrow_requests_to_one_of_their_courses(): void
    {
        $trainer = $this->trainer();
        $first = Course::factory()->create(['trainer_id' => $trainer->id, 'name' => 'Laravel Basics']);
        $second = Course::factory()->create(['trainer_id' => $trainer->id, 'name' => 'Advanced PHP']);
        $this->enroll($first, 'First Student', 'pending');
        $this->enroll($second, 'Second Student', 'pending');
        $this->signIn($trainer);

        $this->get(route('trainer.dashboard', ['course' => $first->id]))
            ->assertOk()
            ->assertViewHas('requests', fn ($page) => $page->pluck('course_id')->unique()->all() === [$first->id])
            // The card and the pill keep counting every waiting request.
            ->assertViewHas('pendingTotal', 2);
    }

    public function test_a_trainer_cannot_filter_to_a_course_that_is_not_theirs(): void
    {
        $trainer = $this->trainer();
        $mine = Course::factory()->create(['trainer_id' => $trainer->id, 'name' => 'My Course']);
        $someoneElses = Course::factory()->create(['name' => 'Another Trainer Course']);
        $this->enroll($mine, 'My Student', 'pending');
        $this->enroll($someoneElses, 'Their Student', 'pending');
        $this->signIn($trainer);

        // A course id from another trainer is not one of the answers the page
        // offers, so it is ignored and the whole queue stays visible.
        $this->get(route('trainer.dashboard', ['course' => $someoneElses->id]))
            ->assertOk()
            ->assertViewHas('requests', fn ($page) => $page->pluck('course_id')->unique()->all() === [$mine->id]);
    }

    public function test_a_trainer_can_search_their_courses_and_a_course_roster(): void
    {
        $trainer = $this->trainer();
        $laravel = Course::factory()->create(['trainer_id' => $trainer->id, 'name' => 'Laravel Basics']);
        Course::factory()->create(['trainer_id' => $trainer->id, 'name' => 'Advanced PHP']);
        $this->enroll($laravel, 'Amina Salah', 'approve');
        $this->enroll($laravel, 'Bassem Adel', 'approve');
        $this->signIn($trainer);

        $this->get(route('trainer.dashboard', ['q' => 'Laravel']))
            ->assertOk()
            ->assertViewHas('courses', fn ($page) => $page->pluck('name')->all() === ['Laravel Basics']);

        $this->get(route('trainer.courses.show', ['course' => $laravel->id, 'q' => 'Amina']))
            ->assertOk()
            ->assertSee('Amina Salah')
            ->assertDontSee('Bassem Adel');
    }

    private function trainer(?string $email = null): Trainer
    {
        $trainer = Trainer::factory()->create();
        $trainer->email = $email ?: 'trainer'.$trainer->id.'@example.test';
        $trainer->password = Hash::make(self::ORIGINAL);
        $trainer->save();

        return $trainer;
    }

    private function signIn(Trainer $trainer, string $password = self::ORIGINAL): void
    {
        Auth::forgetGuards();
        $this->post('/trainer/login', ['email' => $trainer->email, 'password' => $password])->assertRedirect('/trainer');
    }

    private function enroll(Course $course, string $name, string $status): Student
    {
        $student = Student::factory()->create(['name' => $name]);
        DB::table('course_student')->insert([
            'course_id' => $course->id, 'student_id' => $student->id, 'status' => $status,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return $student;
    }

    private function decisionUrl(Course $course, Student $student): string
    {
        return '/trainer/courses/'.$course->id.'/requests/'.$student->id;
    }

    private function passwordFields(string $password = self::CHANGED): array
    {
        return ['password' => $password, 'password_confirmation' => $password];
    }
}
