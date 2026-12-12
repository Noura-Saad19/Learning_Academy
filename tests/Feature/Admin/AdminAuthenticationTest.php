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

    public function test_admin_signs_out(): void
    {
        $this->signInAsAdmin();

        $response = $this->post(route('admin.logout'));

        $response->assertRedirect(route('admin.login'));
        $this->assertGuest('admin');
    }
}
