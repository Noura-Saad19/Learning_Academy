<?php

namespace Tests\Feature\Notifications;

use App\Models\Admin;
use App\Models\Student;
use App\Models\Trainer;
use App\Support\PushNotifications;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * The endpoint a private notification channel is signed through.
 *
 * Pusher delivers a private channel only to a client the server has authorised,
 * and the server authorises exactly one channel per reader: the one it would push
 * to for them. So the endpoint is where a reader could otherwise try to listen to
 * somebody else, and it is what these tests are about.
 *
 * The address is written out rather than built with route(), and the root is
 * forced to this machine: a deployed install is served under a path, and a test
 * that took its addresses from that would ask for an address no route answers.
 */
class PushAuthTest extends TestCase
{
    use RefreshDatabase;

    private const AUTH = '/notifications/push-auth';

    protected function setUp(): void
    {
        parent::setUp();

        URL::forceRootUrl('http://localhost');

        config([
            'services.pusher.app_id' => '123',
            'services.pusher.key' => 'test-key',
            'services.pusher.secret' => 'test-secret',
            'services.pusher.cluster' => 'eu',
        ]);
    }

    public function test_a_guest_is_refused(): void
    {
        $this->postJson(self::AUTH, [
            'socket_id' => '1234.5678',
            'channel_name' => 'private-notifications.student.1',
        ])->assertForbidden();
    }

    public function test_a_student_is_signed_in_for_their_own_channel(): void
    {
        $student = Student::factory()->create();

        $response = $this->actingAs($student, 'student')->postJson(self::AUTH, [
            'socket_id' => '1234.5678',
            'channel_name' => 'private-notifications.student.'.$student->id,
        ])->assertOk();

        // the answer is the key and the signature over the socket and the channel,
        // which is what Pusher checks with the same secret
        $expected = 'test-key:'.hash_hmac('sha256', '1234.5678:private-notifications.student.'.$student->id, 'test-secret');

        $this->assertSame($expected, $response->json('auth'));
    }

    public function test_a_student_cannot_be_signed_in_for_somebody_elses_channel(): void
    {
        $student = Student::factory()->create();
        $other = Student::factory()->create();

        $this->actingAs($student, 'student')->postJson(self::AUTH, [
            'socket_id' => '1234.5678',
            'channel_name' => 'private-notifications.student.'.$other->id,
        ])->assertForbidden();
    }

    public function test_a_channel_of_another_area_is_refused(): void
    {
        $student = Student::factory()->create();
        $admin = Admin::factory()->create();

        // the same number in another area: the channel carries the guard, and a
        // student's session must not authorise the admin's channel
        $this->actingAs($student, 'student')->postJson(self::AUTH, [
            'socket_id' => '1234.5678',
            'channel_name' => 'private-notifications.admin.'.$admin->id,
        ])->assertForbidden();
    }

    public function test_a_trainer_is_signed_in_for_their_own_channel(): void
    {
        $trainer = Trainer::factory()->create();

        $this->actingAs($trainer, 'trainer')->postJson(self::AUTH, [
            'socket_id' => '99.1',
            'channel_name' => 'private-notifications.trainer.'.$trainer->id,
        ])->assertOk();
    }

    public function test_the_socket_id_has_to_look_like_one(): void
    {
        $student = Student::factory()->create();

        $this->actingAs($student, 'student')->postJson(self::AUTH, [
            'socket_id' => 'not-a-socket',
            'channel_name' => 'private-notifications.student.'.$student->id,
        ])->assertStatus(422);
    }

    public function test_a_site_without_pusher_answers_404(): void
    {
        config(['services.pusher.app_id' => null, 'services.pusher.key' => null, 'services.pusher.secret' => null, 'services.pusher.cluster' => null]);

        $student = Student::factory()->create();

        $this->actingAs($student, 'student')->postJson(self::AUTH, [
            'socket_id' => '1234.5678',
            'channel_name' => 'private-notifications.student.'.$student->id,
        ])->assertNotFound();
    }

    public function test_the_bell_hands_the_page_where_to_sign_and_the_token_to_do_it_with(): void
    {
        $student = Student::factory()->create();

        $partial = [
            'guard' => 'student',
            'route' => 'student.notifications.index',
            'feed' => 'student.notifications.feed',
        ];

        // with nobody signed in the bell draws nothing at all
        $this->assertStringNotContainsString('data-notification-push-auth', view('partials.notification-bell', $partial)->render());

        $this->actingAs($student, 'student');

        $html = view('partials.notification-bell', $partial)->render();

        $this->assertStringContainsString('data-notification-push-key="test-key"', $html);
        $this->assertStringContainsString('data-notification-push-channel="private-notifications.student.'.$student->id.'"', $html);
        $this->assertStringContainsString('data-notification-push-auth="', $html);
        $this->assertStringContainsString('notifications/push-auth"', $html);
        $this->assertStringContainsString('data-notification-push-token="', $html);
        $this->assertTrue(PushNotifications::enabled());
    }
}
