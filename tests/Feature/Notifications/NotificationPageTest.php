<?php

namespace Tests\Feature\Notifications;

use App\Models\Admin;
use App\Models\Student;
use App\Models\Trainer;
use App\Notifications\EnrollmentDecided;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * The bell and the page behind it, in the three signed-in areas.
 *
 * The bell counts what the reader has not opened, and opening the page is what
 * empties it: the rows that were unread when the page was drawn are marked read,
 * and the page still marks them as new so the reader can see what just arrived.
 */
class NotificationPageTest extends TestCase
{
    use RefreshDatabase;

    private const TRAINER_PASSWORD = 'midnight-academy-472';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_the_students_header_counts_what_they_have_not_opened(): void
    {
        $student = $this->student();
        $this->notify($student);
        $this->notify($student);
        $this->notify($student, [], now());

        $html = $this->actingAs($student, 'student')->get(route('student.enrollments'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/notification-bell__count[^>]*>2</', $html);
    }

    public function test_the_trainer_workspace_counts_what_they_have_not_opened(): void
    {
        $trainer = $this->trainer();
        $this->notify($trainer);
        $this->signInTrainer($trainer);

        $html = $this->get('/trainer')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/notification-bell__count[^>]*>1</', $html);
    }

    public function test_the_admin_top_bar_counts_what_they_have_not_opened(): void
    {
        $admin = $this->signInAsAdmin();
        $this->notify($admin);
        $this->notify($admin);

        $html = $this->get(route('admin.home'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/notification-bell__count[^>]*>2</', $html);
    }

    public function test_a_reader_with_nothing_unread_gets_a_bell_and_no_number(): void
    {
        $student = $this->student();

        $html = $this->actingAs($student, 'student')->get(route('student.enrollments'))->assertOk()->getContent();

        $this->assertStringContainsString('notification-bell', $html);
        $this->assertStringNotContainsString('notification-bell__count', $html);
    }

    public function test_opening_the_page_marks_what_it_shows_as_read(): void
    {
        $student = $this->student();
        $this->notify($student, ['title' => 'Your place is confirmed']);
        $this->notify($student, ['title' => 'A second notice']);

        $this->actingAs($student, 'student')
            ->get(route('student.notifications.index'))
            ->assertOk()
            ->assertSee('Your place is confirmed')
            ->assertSee('A second notice');

        $this->assertSame(0, $student->unreadNotifications()->count());
        $this->assertSame(2, $student->notifications()->count());
    }

    public function test_the_page_marks_which_of_them_were_new(): void
    {
        $student = $this->student();
        $this->notify($student, ['title' => 'Fresh news']);

        $this->actingAs($student, 'student')
            ->get(route('student.notifications.index'))
            ->assertOk()
            ->assertSee('Fresh news')
            ->assertSee('New');
    }

    public function test_a_page_only_marks_the_rows_it_showed(): void
    {
        $student = $this->student();

        for ($i = 0; $i < 18; $i++) {
            $this->notify($student, ['title' => 'Notice '.$i]);
        }

        $this->actingAs($student, 'student')->get(route('student.notifications.index'))->assertOk();

        // One page of the list is 15 rows, so three are still waiting.
        $this->assertSame(15, $student->readNotifications()->count());
        $this->assertSame(3, $student->unreadNotifications()->count());
    }

    public function test_clearing_the_rest_reaches_the_rows_on_the_other_pages(): void
    {
        $student = $this->student();

        for ($i = 0; $i < 18; $i++) {
            $this->notify($student, ['title' => 'Notice '.$i]);
        }

        $this->actingAs($student, 'student')
            ->post(route('student.notifications.readAll'))
            ->assertRedirect(route('student.notifications.index'));

        $this->assertSame(0, $student->unreadNotifications()->count());
        $this->assertSame(18, $student->notifications()->count());
    }

    public function test_a_trainer_sees_their_own_notices_and_nobody_elses(): void
    {
        $mine = $this->trainer();
        $theirs = $this->trainer();
        $this->notify($mine, ['title' => 'A place was requested on your course']);
        $this->notify($theirs, ['title' => 'A notice for the other trainer']);
        $this->signInTrainer($mine);

        $this->get(route('trainer.notifications.index'))
            ->assertOk()
            ->assertSee('A place was requested on your course')
            ->assertDontSee('A notice for the other trainer');
    }

    public function test_each_area_has_its_own_page(): void
    {
        $student = $this->student();
        $admin = $this->signInAsAdmin();
        $trainer = $this->trainer();
        $this->notify($admin, ['title' => 'An admin notice']);
        $this->notify($trainer, ['title' => 'A trainer notice']);

        $this->get(route('admin.notifications.index'))->assertOk()->assertSee('An admin notice');

        Auth::forgetGuards();
        $this->actingAs($student, 'student')->get(route('student.notifications.index'))->assertOk()->assertDontSee('An admin notice');

        Auth::forgetGuards();
        $this->signInTrainer($trainer);
        $this->get(route('trainer.notifications.index'))->assertOk()->assertSee('A trainer notice')->assertDontSee('An admin notice');
    }

    private function student(): Student
    {
        return Student::factory()->create(['email_verified_at' => now()]);
    }

    private function trainer(): Trainer
    {
        $trainer = Trainer::factory()->create();
        $trainer->email = 'trainer'.$trainer->id.'@example.test';
        $trainer->password = Hash::make(self::TRAINER_PASSWORD);
        $trainer->save();

        return $trainer;
    }

    private function signInTrainer(Trainer $trainer): void
    {
        Auth::forgetGuards();
        $this->post('/trainer/login', ['email' => $trainer->email, 'password' => self::TRAINER_PASSWORD])
            ->assertRedirect('/trainer');
    }

    /**
     * A row in a reader's bell, written the way the database channel writes it,
     * so these tests can count and open notices without inventing an event.
     */
    private function notify($notifiable, array $data = [], $readAt = null): void
    {
        $notifiable->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => EnrollmentDecided::class,
            'data' => array_merge([
                'kind' => 'enrollment_approved',
                'title' => 'Your place is confirmed',
                'body' => 'The academy approved your request.',
                'url' => route('student.enrollments'),
            ], $data),
            'read_at' => $readAt,
        ]);
    }
}
