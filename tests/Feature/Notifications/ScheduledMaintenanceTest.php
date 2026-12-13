<?php

namespace Tests\Feature\Notifications;

use App\Models\Course;
use App\Models\Student;
use App\Notifications\EnrollmentDecided;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * The two things that run at night.
 *
 * A working academy writes a notice per reader per event, and registering
 * creates an account before the address is proven. Neither may grow without
 * end, and neither cleanup may take something the academy still needs: an
 * unread notice is somebody's work, and an account with a request on record is
 * a person's history.
 */
class ScheduledMaintenanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_a_read_notice_older_than_the_window_is_deleted(): void
    {
        $student = Student::factory()->create();
        $this->notice($student, now()->subDays(120), now()->subDays(119));

        $this->artisan('academy:prune-notifications', ['--days' => 90])->assertExitCode(0);

        $this->assertSame(0, $student->notifications()->count());
    }

    public function test_a_read_notice_inside_the_window_stays(): void
    {
        $student = Student::factory()->create();
        $this->notice($student, now()->subDays(30), now()->subDays(29));

        $this->artisan('academy:prune-notifications', ['--days' => 90])->assertExitCode(0);

        $this->assertSame(1, $student->notifications()->count());
    }

    public function test_an_unread_notice_is_kept_however_old_it_is(): void
    {
        $student = Student::factory()->create();
        $this->notice($student, now()->subDays(400), null);

        $this->artisan('academy:prune-notifications', ['--days' => 90])->assertExitCode(0);

        $this->assertSame(1, $student->notifications()->count());
        $this->assertSame(1, $student->unreadNotifications()->count());
    }

    public function test_a_window_shorter_than_a_day_is_refused(): void
    {
        $this->artisan('academy:prune-notifications', ['--days' => 0])->assertExitCode(1);
    }

    public function test_an_unconfirmed_account_older_than_the_window_is_removed(): void
    {
        $stale = Student::factory()->create(['email_verified_at' => null, 'created_at' => now()->subDays(40)]);

        $this->artisan('academy:prune-unverified-students', ['--days' => 30])->assertExitCode(0);

        $this->assertDatabaseMissing('students', ['id' => $stale->id]);
    }

    public function test_an_unconfirmed_account_inside_the_window_is_left_alone(): void
    {
        $young = Student::factory()->create(['email_verified_at' => null, 'created_at' => now()->subDays(5)]);

        $this->artisan('academy:prune-unverified-students', ['--days' => 30])->assertExitCode(0);

        $this->assertDatabaseHas('students', ['id' => $young->id]);
    }

    public function test_a_confirmed_account_is_never_removed(): void
    {
        $student = Student::factory()->create([
            'email_verified_at' => now(),
            'created_at' => now()->subDays(400),
        ]);

        $this->artisan('academy:prune-unverified-students', ['--days' => 30])->assertExitCode(0);

        $this->assertDatabaseHas('students', ['id' => $student->id]);
    }

    public function test_an_unconfirmed_account_holding_a_request_is_kept(): void
    {
        $course = Course::factory()->create();
        $student = Student::factory()->create(['email_verified_at' => null, 'created_at' => now()->subDays(40)]);
        $student->courses()->attach($course->id, ['status' => 'pending']);

        $this->artisan('academy:prune-unverified-students', ['--days' => 30])
            ->expectsOutput('Left 1 unconfirmed account(s) in place because they hold a request, a review or a removal record.')
            ->assertExitCode(0);

        $this->assertDatabaseHas('students', ['id' => $student->id]);
        $this->assertDatabaseHas('course_student', ['student_id' => $student->id, 'course_id' => $course->id]);
    }

    public function test_removing_an_account_takes_its_notices_with_it(): void
    {
        $student = Student::factory()->create(['email_verified_at' => null, 'created_at' => now()->subDays(40)]);
        $this->notice($student, now(), null);

        $this->artisan('academy:prune-unverified-students', ['--days' => 30])->assertExitCode(0);

        $this->assertDatabaseMissing('students', ['id' => $student->id]);
        $this->assertSame(0, DB::table('notifications')->where('notifiable_id', $student->id)->count());
    }

    public function test_both_cleanups_are_on_the_schedule(): void
    {
        // The schedule is what a cron entry runs, so it is read the way the
        // scheduler reads it: the events the console kernel registered.
        $this->app->make(ConsoleKernel::class)->bootstrap();
        $commands = collect($this->app->make(Schedule::class)->events())
            ->map(function ($event) {
                return (string) $event->command;
            })
            ->implode("\n");

        $this->assertStringContainsString('academy:prune-notifications --days=90', $commands);
        $this->assertStringContainsString('academy:prune-unverified-students --days=30', $commands);
    }

    /**
     * A row in a reader's bell with the age the test needs it to have.
     */
    private function notice(Student $student, $createdAt, $readAt): void
    {
        $student->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => EnrollmentDecided::class,
            'data' => ['kind' => 'enrollment_approved', 'title' => 'Notice', 'body' => 'Body', 'url' => '/'],
            'read_at' => $readAt,
            'created_at' => $createdAt,
        ]);
    }
}
