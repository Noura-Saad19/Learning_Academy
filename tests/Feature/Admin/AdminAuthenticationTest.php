<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_signs_in_with_the_seeded_account(): void
    {
        $this->seed(AdminSeeder::class);

        $response = $this->post('/dashboard/do-login', [
            'email' => AdminSeeder::EMAIL,
            'password' => AdminSeeder::PASSWORD,
        ]);

        $response->assertRedirect(route('admin.home'));
        $this->assertAuthenticatedAs(Admin::where('email', AdminSeeder::EMAIL)->first(), 'admin');
    }

    public function test_admin_cannot_sign_in_with_a_wrong_password(): void
    {
        $this->seed(AdminSeeder::class);

        $response = $this->from(route('admin.login'))->post('/dashboard/do-login', [
            'email' => AdminSeeder::EMAIL,
            'password' => 'not-the-password',
        ]);

        $response->assertRedirect(route('admin.login'));
        $this->assertGuest('admin');
    }

    public function test_admin_cannot_sign_in_with_an_unknown_email(): void
    {
        $response = $this->from(route('admin.login'))->post('/dashboard/do-login', [
            'email' => 'nobody@learningacademy.test',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('admin.login'));
        $this->assertGuest('admin');
    }

    public function test_sign_in_requires_an_email_and_a_password(): void
    {
        $response = $this->post('/dashboard/do-login', []);

        $response->assertSessionHasErrors(['email', 'password']);
        $this->assertGuest('admin');
    }

    public function test_the_login_page_renders(): void
    {
        $this->get(route('admin.login'))->assertOk();
    }

    public function test_a_signed_in_admin_is_sent_to_the_dashboard_instead_of_the_login_form(): void
    {
        $admin = Admin::factory()->create();
        $this->actingAs($admin, 'admin');

        $this->get(route('admin.login'))->assertRedirect(route('admin.home'));
    }

    public function test_a_signed_in_admin_cannot_post_the_login_form_again(): void
    {
        $admin = Admin::factory()->create();
        $this->actingAs($admin, 'admin');

        $response = $this->post('/dashboard/do-login', [
            'email' => 'someone-else@learningacademy.test',
            'password' => 'not-the-password',
        ]);

        $response->assertRedirect(route('admin.home'));
        $this->assertAuthenticatedAs($admin, 'admin');
    }

    public function test_admin_signs_out(): void
    {
        $this->signInAsAdmin();

        $response = $this->post(route('admin.logout'));

        $response->assertRedirect(route('admin.login'));
        $this->assertGuest('admin');
    }

    public function test_five_failed_sign_ins_lock_that_email_and_ip_out(): void
    {
        $this->seed(AdminSeeder::class);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from(route('admin.login'))->post('/dashboard/do-login', [
                'email' => AdminSeeder::EMAIL,
                'password' => 'not-the-password',
            ])->assertRedirect(route('admin.login'));
        }

        $response = $this->from(route('admin.login'))->post('/dashboard/do-login', [
            'email' => AdminSeeder::EMAIL,
            'password' => 'not-the-password',
        ]);

        $response->assertRedirect(route('admin.login'));
        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString(
            'Too many failed sign-in attempts. Please wait 15 minutes and try again.',
            session('errors')->first('email')
        );
        $this->assertGuest('admin');
    }

    public function test_the_right_password_is_refused_while_the_lock_holds(): void
    {
        $this->seed(AdminSeeder::class);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/dashboard/do-login', [
                'email' => AdminSeeder::EMAIL,
                'password' => 'not-the-password',
            ]);
        }

        $response = $this->post('/dashboard/do-login', [
            'email' => AdminSeeder::EMAIL,
            'password' => AdminSeeder::PASSWORD,
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest('admin');
    }

    public function test_a_good_sign_in_clears_the_failed_attempts(): void
    {
        $this->seed(AdminSeeder::class);

        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->post('/dashboard/do-login', [
                'email' => AdminSeeder::EMAIL,
                'password' => 'not-the-password',
            ]);
        }

        $this->post('/dashboard/do-login', [
            'email' => AdminSeeder::EMAIL,
            'password' => AdminSeeder::PASSWORD,
        ])->assertRedirect(route('admin.home'));

        $this->assertAuthenticated('admin');
        $this->post(route('admin.logout'));

        // The count started again, so four more failures are still not a lock.
        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->post('/dashboard/do-login', [
                'email' => AdminSeeder::EMAIL,
                'password' => 'not-the-password',
            ]);
        }

        $this->post('/dashboard/do-login', [
            'email' => AdminSeeder::EMAIL,
            'password' => 'not-the-password',
        ]);

        $this->assertStringContainsString(
            'These credentials do not match our records.',
            session('errors')->first('email')
        );
    }

    public function test_the_lock_does_not_follow_another_email_or_another_ip(): void
    {
        $this->seed(AdminSeeder::class);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/dashboard/do-login', [
                'email' => AdminSeeder::EMAIL,
                'password' => 'not-the-password',
            ]);
        }

        // Another address from the same IP is not locked.
        $this->post('/dashboard/do-login', [
            'email' => 'someone-else@learningacademy.test',
            'password' => 'not-the-password',
        ])->assertSessionHasErrors('email');

        $this->assertStringContainsString(
            'These credentials do not match our records.',
            session('errors')->first('email')
        );

        // The locked address is not locked from another IP.
        $this->withServerVariables(['REMOTE_ADDR' => '10.9.8.7'])->post('/dashboard/do-login', [
            'email' => AdminSeeder::EMAIL,
            'password' => AdminSeeder::PASSWORD,
        ])->assertRedirect(route('admin.home'));

        $this->assertAuthenticated('admin');
    }
}
