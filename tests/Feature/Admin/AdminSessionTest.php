<?php

namespace Tests\Feature\Admin;

use App\Http\Middleware\AdminAuth;
use App\Models\Admin;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * What a dashboard session is tied to: the password it was opened with, and an
 * identifier that does not outlive signing out.
 */
class AdminSessionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A password that satisfies the site's policy, so the change form accepts it.
     */
    private const NEW_PASSWORD = 'Str0ng!Pass1';

    public function test_signing_in_records_the_password_the_session_was_opened_with(): void
    {
        $this->seed(AdminSeeder::class);

        $this->post('/dashboard/do-login', [
            'email' => AdminSeeder::EMAIL,
            'password' => AdminSeeder::PASSWORD,
        ])->assertRedirect(route('admin.home'));

        $admin = Admin::where('email', AdminSeeder::EMAIL)->firstOrFail();

        $this->assertSame(
            AdminAuth::fingerprint($admin->getAuthPassword()),
            session(AdminAuth::SESSION_PASSWORD)
        );
    }

    public function test_a_session_whose_password_no_longer_matches_is_signed_out(): void
    {
        $this->signInAsAdmin();

        // What a session opened before somebody changed the password holds.
        $this->withSession([AdminAuth::SESSION_PASSWORD => AdminAuth::fingerprint('a-password-from-before')]);

        $this->get(route('admin.home'))->assertRedirect(route('admin.login'));

        $this->assertGuest('admin');
    }

    public function test_a_session_opened_before_this_check_is_left_alone(): void
    {
        $this->signInAsAdmin();

        $this->get(route('admin.home'))->assertOk();
    }

    public function test_changing_the_password_keeps_this_session_and_records_the_new_one(): void
    {
        $this->fakeBreachService();

        $admin = $this->signInAsAdmin();
        $before = AdminAuth::fingerprint($admin->getAuthPassword());

        $this->withSession([AdminAuth::SESSION_PASSWORD => $before]);

        $this->post(route('admin.profile.password'), [
            'current_password' => 'password',
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ])->assertSessionHasNoErrors();

        $after = AdminAuth::fingerprint($admin->fresh()->getAuthPassword());

        $this->assertNotSame($before, $after, 'the password on the row should have changed');
        $this->assertSame($after, session(AdminAuth::SESSION_PASSWORD), 'this session should carry the new password');
    }

    public function test_signing_out_clears_the_session_and_its_fingerprint(): void
    {
        $admin = $this->signInAsAdmin();

        $this->withSession([AdminAuth::SESSION_PASSWORD => AdminAuth::fingerprint($admin->getAuthPassword())]);

        $this->get(route('admin.home'))->assertOk();

        $this->assertSame(
            AdminAuth::fingerprint($admin->getAuthPassword()),
            session(AdminAuth::SESSION_PASSWORD)
        );

        // Stop sending the value with each request: from here the session store
        // is what the requests carry, so a sign-out that leaves it behind shows.
        $this->flushSession();

        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));

        $this->assertGuest('admin');
        $this->assertNull(session(AdminAuth::SESSION_PASSWORD));
    }
}
