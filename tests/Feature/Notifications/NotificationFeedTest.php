<?php

namespace Tests\Feature\Notifications;

use App\Models\Admin;
use App\Models\Student;
use App\Support\NotificationFeed;
use App\Support\PushNotifications;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * The bell that keeps itself current.
 *
 * The timer asks an endpoint, so the endpoint is what has to be right: it answers
 * for the reader the guard signed in, and for nobody else. Push is the optional
 * second layer and is off unless the four values are in the environment.
 */
class NotificationFeedTest extends TestCase
{
    use RefreshDatabase;

    private function notice(Student $student, string $title): void
    {
        $student->notifications()->create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'type' => 'App\Notifications\AcademyNotification',
            'data' => ['title' => $title, 'url' => '/student/enrollments'],
            'read_at' => null,
        ]);
    }

    public function test_the_feed_answers_the_signed_in_students_own_notices(): void
    {
        $student = Student::factory()->create(['email_verified_at' => now()]);
        $other = Student::factory()->create(['email_verified_at' => now()]);

        $this->notice($student, 'Your place on Laravel is confirmed');
        $this->notice($other, 'A notice for somebody else');

        $response = $this->actingAs($student, 'student')
            ->getJson(route('student.notifications.feed'))
            ->assertOk();

        $payload = $response->json();

        $this->assertSame(1, $payload['unread']);
        $this->assertSame(1, $payload['count']);
        $this->assertStringContainsString('Your place on Laravel is confirmed', $payload['html']);
        $this->assertStringNotContainsString('A notice for somebody else', $payload['html']);
        $this->assertStringContainsString('no-store', (string) $response->headers->get('cache-control'));
    }

    public function test_a_reader_who_is_not_signed_in_gets_nothing(): void
    {
        foreach (['student', 'trainer', 'admin'] as $area) {
            $this->get(route($area.'.notifications.feed'))->assertRedirect();
        }
    }

    public function test_an_admin_reads_their_own_bell_and_not_a_students(): void
    {
        $student = Student::factory()->create(['email_verified_at' => now()]);
        $this->notice($student, 'A student notice');

        $admin = Admin::factory()->create();
        $admin->notifications()->create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'type' => 'App\Notifications\AcademyNotification',
            'data' => ['title' => 'A request is waiting for an answer', 'url' => '/dashboard/requests'],
            'read_at' => null,
        ]);

        $payload = $this->actingAs($admin, 'admin')
            ->getJson(route('admin.notifications.feed'))
            ->assertOk()
            ->json();

        $this->assertStringContainsString('A request is waiting for an answer', $payload['html']);
        $this->assertStringNotContainsString('A student notice', $payload['html']);
    }

    public function test_the_page_carries_the_notices_and_the_feed_address_without_needing_the_script(): void
    {
        $student = Student::factory()->create(['email_verified_at' => now()]);
        $this->notice($student, 'A notice drawn with the page');

        $response = $this->actingAs($student, 'student')
            ->get(route('student.enrollments'))
            ->assertOk();

        // the notices are in the HTML, so a reader without the script still
        // opens a panel that has something in it
        $response->assertSee('A notice drawn with the page');
        // and the panel names the endpoint the timer asks
        $response->assertSee(e(route('student.notifications.feed')), false);
        $response->assertSee('data-notification-interval="30000"', false);
    }

    public function test_push_is_off_until_the_four_values_are_set_and_then_it_is_on(): void
    {
        config(['services.pusher.app_id' => null, 'services.pusher.key' => null, 'services.pusher.secret' => null, 'services.pusher.cluster' => null]);

        $this->assertFalse(PushNotifications::enabled());

        // a notice written on a site with no push sends nothing anywhere
        \Illuminate\Support\Facades\Http::fake();
        $student = Student::factory()->create(['email_verified_at' => now()]);
        PushNotifications::notify($student, 1);
        \Illuminate\Support\Facades\Http::assertNothingSent();

        config([
            'services.pusher.app_id' => '123',
            'services.pusher.key' => 'key',
            'services.pusher.secret' => 'secret',
            'services.pusher.cluster' => 'eu',
        ]);

        $this->assertTrue(PushNotifications::enabled());
        $this->assertSame('private-notifications.student.'.$student->id, PushNotifications::channelFor($student));

        \Illuminate\Support\Facades\Http::fake();
        PushNotifications::notify($student, 2);
        \Illuminate\Support\Facades\Http::assertSent(function ($request) use ($student) {
            return str_contains($request->url(), 'api-eu.pusher.com')
                && str_contains($request->url(), 'auth_signature=')
                && str_contains((string) $request->body(), 'private-notifications.student.'.$student->id);
        });
    }
}
