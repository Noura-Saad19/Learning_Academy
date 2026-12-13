<?php

namespace Tests\Feature\Notifications;

use App\Models\Admin;
use App\Models\Course;
use App\Models\Student;
use App\Notifications\EnrollmentDecided;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/**
 * How a notice travels, and why a broken mail server cannot cost it.
 *
 * A queued notification is dispatched as one job per channel, in the order the
 * class names them. The row for the bell and the email are therefore two
 * separate attempts: the email can fail, retry three times, or never run at all
 * while the worker is stopped, and the row is still there.
 */
class NotificationDeliveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_a_notice_leaves_as_one_job_for_the_row_and_one_for_the_mail(): void
    {
        Queue::fake();

        $student = Student::factory()->create();
        $course = Course::factory()->create();

        $student->notify(new EnrollmentDecided($student, $course, 'approve'));

        Queue::assertPushed(SendQueuedNotifications::class, 2);
    }

    public function test_the_row_channel_is_named_before_the_mail_channel(): void
    {
        $student = Student::factory()->create();
        $course = Course::factory()->create();

        // The order is the guarantee: the row is written before the mail is
        // attempted, so a failure in the second cannot lose the first.
        $this->assertSame(['database', 'mail'], (new EnrollmentDecided($student, $course, 'approve'))->via($student));
    }

    public function test_a_mail_server_that_is_down_does_not_lose_the_row(): void
    {
        // A server that refuses every connection, which is what the worker meets
        // when SMTP is down. The test queue runs inside the request, so the
        // failure surfaces here instead of in the worker.
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => '127.0.0.1',
            'mail.mailers.smtp.port' => 1,
            'mail.mailers.smtp.username' => null,
            'mail.mailers.smtp.password' => null,
            'mail.mailers.smtp.encryption' => null,
        ]);

        $student = Student::factory()->create(['email' => 'mona@example.com']);
        $course = Course::factory()->create();

        try {
            $student->notify(new EnrollmentDecided($student, $course, 'approve'));
        } catch (\Throwable $exception) {
            // Expected: the mail channel could not reach the server.
        }

        $this->assertSame(1, $student->notifications()->count());
        $this->assertNull($student->notifications()->first()->read_at);
    }

    public function test_a_closed_account_keeps_the_row_and_is_not_emailed(): void
    {
        Notification::fake();

        $student = Student::factory()->create();
        $student->archive();
        $course = Course::factory()->create();

        $student->notify(new EnrollmentDecided($student, $course, 'approve'));

        Notification::assertSentTo($student, EnrollmentDecided::class, function ($notification, $channels) {
            return array_values($channels) === ['database'];
        });
    }

    public function test_a_closed_account_still_finds_the_row_when_it_signs_in(): void
    {
        $student = Student::factory()->create(['email_verified_at' => now()]);
        $course = Course::factory()->create();
        $student->courses()->attach($course->id, ['status' => 'pending']);
        $student->archive();

        $this->signInAsAdmin();
        $this->post(route('admin.students.approveCourses', [$student->id, $course->id]));

        $this->assertSame(1, $student->notifications()->count());

        // The account is closed, but it can still sign in and read its own
        // record, so the notice is not lost to it.
        Auth::forgetGuards();

        $this->actingAs($student, 'student')->get(route('student.notifications.index'))
            ->assertOk()
            ->assertSee(__('notifications.enrollment_decided.approved_title', ['course' => $course->name]));
    }

    public function test_a_notice_is_written_in_the_readers_own_language(): void
    {
        $student = Student::factory()->create(['locale' => 'ar']);
        $course = Course::factory()->create(['name' => 'Laravel Basics']);
        $student->courses()->attach($course->id, ['status' => 'pending']);

        $this->signInAsAdmin();
        $this->post(route('admin.students.approveCourses', [$student->id, $course->id]));

        $this->assertSame(
            __('notifications.enrollment_decided.approved_title', ['course' => $course->name], 'ar'),
            $student->notifications()->first()->data['title']
        );
    }

    public function test_the_admins_notice_arrives_in_the_language_the_admin_chose(): void
    {
        $admin = Admin::factory()->create(['locale' => 'ar']);
        $course = Course::factory()->create(['name' => 'Laravel Basics']);
        $student = Student::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($student, 'student')->post(route('student.enrollments.request', $course->id));

        $this->assertSame(
            __('notifications.enrollment_requested.admin_title', ['course' => $course->name], 'ar'),
            $admin->notifications()->first()->data['title']
        );
    }
}
