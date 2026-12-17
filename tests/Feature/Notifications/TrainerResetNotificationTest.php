<?php

namespace Tests\Feature\Notifications;

use App\Models\Trainer;
use App\Support\LocalTrainerDemo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * A trainer who forgets their password hears about it in the bell as well.
 *
 * The mail is the only place the reset link may travel: it is a one-time token,
 * and a bell row is read on a page somebody else's machine may be sitting on. So
 * these tests check both halves of the requirement - a row exists, and the row
 * carries no token - and that the mail the trainer needs still goes out.
 */
class TrainerResetNotificationTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'midnight-academy-472';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_requesting_a_link_writes_a_row_and_still_sends_the_mail(): void
    {
        $trainer = $this->trainer();

        $this->post('/trainer/forgot-password', ['email' => $trainer->email])
            ->assertSessionHas('status', 'If that trainer address is registered, a password link will be sent.');

        // The mail is what actually resets the password, so it has to survive.
        // The suite sends on the array transport, which keeps what was sent as
        // Symfony messages since Laravel 9 dropped SwiftMailer.
        $sent = app('mailer')->getSymfonyTransport()->messages();
        $this->assertCount(1, $sent);
        $recipients = [];
        foreach ($sent->first()->getOriginalMessage()->getTo() as $address) {
            $recipients[] = $address->getAddress();
        }
        $this->assertContains($trainer->email, $recipients);

        $this->assertSame(1, $trainer->notifications()->count());

        $row = $trainer->notifications()->first();
        $this->assertSame('trainer_password_reset', $row->data['kind']);
        $this->assertSame(__('notifications.trainer_reset.title'), $row->data['title']);
        // The request page, never the reset link: the token stays in the email.
        $this->assertSame(route('trainer.password.request'), $row->data['url']);
        $this->assertNull($row->read_at);
    }

    public function test_the_row_carries_no_token_and_no_reset_link(): void
    {
        $trainer = $this->trainer();

        $this->post('/trainer/forgot-password', ['email' => $trainer->email]);

        $row = $trainer->notifications()->first();
        $data = json_encode($row->data);

        $this->assertArrayNotHasKey('token', $row->data);
        // The reset address carries the token in its path, so it must not appear
        // anywhere in the row.
        $this->assertStringNotContainsString('trainer/reset-password', $data);
        $this->assertStringNotContainsString($trainer->email, $data);
    }

    public function test_the_reset_appears_in_the_trainers_bell(): void
    {
        $trainer = $this->trainer();

        $this->post('/trainer/forgot-password', ['email' => $trainer->email]);

        // Signing in is a separate step, and the bell is what the trainer sees
        // when they get there.
        $this->post('/trainer/login', ['email' => $trainer->email, 'password' => self::PASSWORD])
            ->assertRedirect('/trainer');

        $workspace = $this->get('/trainer')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/notification-bell__count[^>]*>1</', $workspace);

        $this->get(route('trainer.notifications.index'))
            ->assertOk()
            ->assertSee(__('notifications.trainer_reset.title'))
            ->assertSee(__('notifications.trainer_reset.body'));
    }

    public function test_an_address_that_is_not_a_trainer_hears_nothing(): void
    {
        $trainer = $this->trainer();

        $this->post('/trainer/forgot-password', ['email' => 'nobody@example.test'])
            ->assertSessionHas('status', 'If that trainer address is registered, a password link will be sent.');

        $this->assertCount(0, app('mailer')->getSymfonyTransport()->messages());
        $this->assertSame(0, $trainer->notifications()->count());
    }

    public function test_the_local_demo_trainer_is_not_written_to(): void
    {
        $demo = Trainer::factory()->create(['email' => LocalTrainerDemo::EMAIL]);

        $this->post('/trainer/forgot-password', ['email' => LocalTrainerDemo::EMAIL])
            ->assertSessionHas('status', 'If that trainer address is registered, a password link will be sent.');

        $this->assertCount(0, app('mailer')->getSymfonyTransport()->messages());
        $this->assertSame(0, $demo->notifications()->count());
    }

    private function trainer(): Trainer
    {
        $trainer = Trainer::factory()->create();
        $trainer->email = 'trainer'.$trainer->id.'@example.test';
        $trainer->password = Hash::make(self::PASSWORD);
        $trainer->save();

        return $trainer;
    }
}
