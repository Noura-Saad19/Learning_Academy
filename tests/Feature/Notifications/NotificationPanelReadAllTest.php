<?php

namespace Tests\Feature\Notifications;

use App\Models\Student;
use App\Notifications\EnrollmentDecided;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * The panel's own way to clear the bell.
 *
 * The notifications page has always offered to mark everything read. The panel
 * is where the reader is when the number bothers them, so the same action lives
 * there too, and it only appears when there is something to clear.
 */
class NotificationPanelReadAllTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_the_panel_offers_to_clear_the_bell_when_something_is_unread(): void
    {
        $student = $this->student();
        $this->notify($student);
        $this->notify($student);

        $html = $this->actingAs($student, 'student')
            ->get(route('student.enrollments'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-notification-read-all', $html);
        $this->assertStringContainsString(__('notifications.page.mark_all_read'), $html);
        $this->assertStringContainsString(route('student.notifications.readAll'), $html);
    }

    public function test_the_panel_offers_nothing_to_clear_when_everything_is_read(): void
    {
        $student = $this->student();
        $this->notify($student, [], now());

        $html = $this->actingAs($student, 'student')
            ->get(route('student.enrollments'))
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString('data-notification-read-all', $html);
    }

    public function test_marking_everything_read_empties_the_bell(): void
    {
        $student = $this->student();
        $this->notify($student);
        $this->notify($student);
        $this->notify($student, [], now());

        $this->actingAs($student, 'student')
            ->post(route('student.notifications.readAll'))
            ->assertRedirect(route('student.notifications.index'));

        $this->assertSame(0, $student->fresh()->unreadNotifications()->count());
    }

    private function student(): Student
    {
        return Student::factory()->create(['email_verified_at' => now()]);
    }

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
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
