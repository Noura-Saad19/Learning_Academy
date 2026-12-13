<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Course;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_profile_page_needs_an_admin(): void
    {
        $this->get(route('admin.profile.edit'))->assertRedirect(route('admin.login'));
    }

    public function test_a_guest_cannot_change_the_profile_or_the_password(): void
    {
        $admin = Admin::factory()->create();

        $this->post(route('admin.profile.update'), [
            'username' => 'Sneaky',
            'email' => 'sneaky@example.test',
        ])->assertRedirect(route('admin.login'));

        $this->post(route('admin.profile.password'), [
            'current_password' => 'password',
            'password' => 'Str0ng!Pass1',
            'password_confirmation' => 'Str0ng!Pass1',
        ])->assertRedirect(route('admin.login'));

        $this->assertNotSame('Sneaky', $admin->fresh()->username);
        $this->assertTrue(Hash::check('password', $admin->fresh()->password));
    }

    public function test_the_profile_shows_the_account_and_what_it_manages(): void
    {
        $admin = $this->signInAsAdmin(Admin::factory()->create([
            'username' => 'Noura Saad',
            'email' => 'noura@learningacademy.test',
        ]));

        $category = Category::factory()->create();
        $trainers = Trainer::factory()->count(2)->create();
        Student::factory()->count(3)->create();
        Course::factory()->count(4)->create([
            'category_id' => $category->id,
            'trainer_id' => $trainers[0]->id,
        ]);

        $response = $this->get(route('admin.profile.edit'));

        $response->assertOk();
        $response->assertSee('Noura Saad');
        $response->assertSee('noura@learningacademy.test');
        $response->assertSee('Administrator');
        $response->assertSee('Joined '.$admin->created_at->format('d M Y'));
        $response->assertSee('What this account manages');

        $response->assertViewHas('students_count', 3);
        $response->assertViewHas('courses_count', 4);
        $response->assertViewHas('trainers_count', 2);
        $response->assertViewHas('categories_count', 1);
    }

    public function test_the_profile_page_never_prints_the_password_hash(): void
    {
        $admin = $this->signInAsAdmin();

        $response = $this->get(route('admin.profile.edit'));

        $response->assertOk();
        $response->assertDontSee($admin->password, false);
    }

    public function test_the_dashboard_links_to_the_profile(): void
    {
        $this->signInAsAdmin();

        $this->get(route('admin.home'))
            ->assertOk()
            ->assertSee(route('admin.profile.edit'), false)
            ->assertSee('Profile');
    }

    public function test_the_admin_changes_their_name_and_email(): void
    {
        $admin = $this->signInAsAdmin(Admin::factory()->create([
            'username' => 'Admin',
            'email' => 'old@learningacademy.test',
        ]));

        $response = $this->post(route('admin.profile.update'), [
            'username' => 'Noura Saad',
            'email' => 'noura@learningacademy.test',
        ]);

        $response->assertRedirect(route('admin.profile.edit'));
        $response->assertSessionHas('admin_profile_status');

        $fresh = $admin->fresh();
        $this->assertSame('Noura Saad', $fresh->username);
        $this->assertSame('noura@learningacademy.test', $fresh->email);
        $this->assertDatabaseHas('admins', ['email' => 'noura@learningacademy.test']);
    }

    public function test_the_name_cannot_be_left_empty(): void
    {
        $admin = $this->signInAsAdmin();

        $this->post(route('admin.profile.update'), [
            'username' => '',
            'email' => 'still@learningacademy.test',
        ])->assertSessionHasErrorsIn('admin', 'username');

        $this->assertSame($admin->username, $admin->fresh()->username);
    }

    public function test_the_email_must_be_a_real_address(): void
    {
        $this->signInAsAdmin();

        $this->post(route('admin.profile.update'), [
            'username' => 'Admin',
            'email' => 'not-an-email',
        ])->assertSessionHasErrorsIn('admin', 'email');
    }

    public function test_the_email_cannot_take_another_accounts_address(): void
    {
        Admin::factory()->create(['email' => 'taken@learningacademy.test']);
        $admin = $this->signInAsAdmin(Admin::factory()->create([
            'email' => 'mine@learningacademy.test',
        ]));

        $this->post(route('admin.profile.update'), [
            'username' => 'Admin',
            'email' => 'taken@learningacademy.test',
        ])->assertSessionHasErrorsIn('admin', 'email');

        $this->assertSame('mine@learningacademy.test', $admin->fresh()->email);
    }

    public function test_the_profile_can_keep_its_own_email(): void
    {
        $admin = $this->signInAsAdmin(Admin::factory()->create([
            'email' => 'mine@learningacademy.test',
        ]));

        $this->post(route('admin.profile.update'), [
            'username' => 'Renamed Admin',
            'email' => 'mine@learningacademy.test',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Renamed Admin', $admin->fresh()->username);
    }

    public function test_the_details_form_keeps_what_was_typed_when_a_field_fails(): void
    {
        $this->signInAsAdmin();

        $response = $this->from(route('admin.profile.edit'))->post(route('admin.profile.update'), [
            'username' => 'Typed Name',
            'email' => 'not-an-email',
        ]);

        $response->assertSessionHasErrorsIn('admin', 'email');

        $this->get(route('admin.profile.edit'))
            ->assertSee('value="Typed Name"', false)
            ->assertSee('not-an-email');
    }

    public function test_the_password_changes_with_the_current_password(): void
    {
        $admin = $this->signInAsAdmin();

        $response = $this->post(route('admin.profile.password'), [
            'current_password' => 'password',
            'password' => 'Str0ng!Pass1',
            'password_confirmation' => 'Str0ng!Pass1',
        ]);

        $response->assertRedirect(route('admin.profile.edit'));
        $response->assertSessionHas('admin_password_status');
        $response->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('Str0ng!Pass1', $admin->fresh()->password));
    }

    public function test_the_password_does_not_change_without_the_current_one(): void
    {
        $admin = $this->signInAsAdmin();

        $response = $this->post(route('admin.profile.password'), [
            'current_password' => 'not-my-password',
            'password' => 'Str0ng!Pass1',
            'password_confirmation' => 'Str0ng!Pass1',
        ]);

        $response->assertSessionHasErrorsIn('admin', 'current_password');
        $this->assertTrue(Hash::check('password', $admin->fresh()->password));
    }

    public function test_a_weak_password_is_refused(): void
    {
        $admin = $this->signInAsAdmin();

        $this->post(route('admin.profile.password'), [
            'current_password' => 'password',
            'password' => 'alllowercase',
            'password_confirmation' => 'alllowercase',
        ])->assertSessionHasErrorsIn('admin', 'password');

        $this->assertTrue(Hash::check('password', $admin->fresh()->password));
    }

    public function test_the_new_password_has_to_be_confirmed(): void
    {
        $admin = $this->signInAsAdmin();

        $this->post(route('admin.profile.password'), [
            'current_password' => 'password',
            'password' => 'Str0ng!Pass1',
            'password_confirmation' => 'Str0ng!Pass2',
        ])->assertSessionHasErrorsIn('admin', 'password');

        $this->assertTrue(Hash::check('password', $admin->fresh()->password));
    }

    public function test_the_typed_passwords_never_come_back_in_old_input(): void
    {
        $this->signInAsAdmin();

        $this->post(route('admin.profile.password'), [
            'current_password' => 'password',
            'password' => 'alllowercase',
            'password_confirmation' => 'alllowercase',
        ])->assertSessionHasErrorsIn('admin', 'password');

        $this->get(route('admin.profile.edit'))
            ->assertDontSee('alllowercase');
    }

    public function test_a_field_error_is_said_once_under_the_field_and_not_in_a_box_on_top(): void
    {
        $this->signInAsAdmin();

        $html = $this->followingRedirects()->from(route('admin.profile.edit'))
            ->post(route('admin.profile.password'), [
                'current_password' => 'password',
                'password' => 'alllowercase',
                'password_confirmation' => 'alllowercase',
            ])->getContent();

        // no summary box: every error here belongs to a field
        $this->assertStringNotContainsString('<ul class="mb-0">', $html);

        // the field shows every message it has, not only the first. Seeded
        // directly because the password rules bail on the first failure, so a
        // real submission only ever carries one message for this field.
        $bag = (new \Illuminate\Support\ViewErrorBag)->put('admin', new \Illuminate\Support\MessageBag([
            'password' => ['First thing wrong with the password.', 'Second thing wrong with the password.'],
        ]));

        $html = $this->withSession(['errors' => $bag])->get(route('admin.profile.edit'))->getContent();

        preg_match_all('/<div class="invalid-feedback d-block">([^<]+)<\/div>/', $html, $found);
        $this->assertCount(1, $found[1]);
        $this->assertStringContainsString('First thing wrong with the password.', $found[1][0]);
        $this->assertStringContainsString('Second thing wrong with the password.', $found[1][0]);
    }

    public function test_an_error_without_a_field_still_shows_in_the_summary_box(): void
    {
        $this->signInAsAdmin();

        $this->withSession(['errors' => new \Illuminate\Support\ViewErrorBag])
            ->get(route('admin.profile.edit'))->assertOk();

        $bag = (new \Illuminate\Support\ViewErrorBag)->put('admin', new \Illuminate\Support\MessageBag(['general' => ['Something went wrong.']]));
        $this->withSession(['errors' => $bag])->get(route('admin.profile.edit'))
            ->assertSee('Something went wrong.');
    }
}
