<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The demo way into each area.
 *
 * The button carries nothing: it posts the name of an area, and the server
 * signs in the account config/demo.php names for it. These tests prove the
 * three things that make it safe to leave on a demo copy - the door does not
 * exist while DEMO_MODE is off, it opens only the configured account, and an
 * account it opens cannot change anything.
 */
class DemoLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_the_buttons_and_the_route_are_not_there_until_the_switch_is_on(): void
    {
        config(['demo.enabled' => false]);

        foreach (['student', 'trainer', 'admin'] as $role) {
            $this->get(route($role.'.login'))
                ->assertOk()
                ->assertDontSee(__('demo.'.$role.'_button'));
        }

        $this->post(route('demo.login', ['role' => 'student']))->assertNotFound();
        $this->assertGuest('student');
    }

    public function test_each_sign_in_page_offers_its_own_button_and_carries_no_address(): void
    {
        config(['demo.enabled' => true]);

        foreach (['student', 'trainer', 'admin'] as $role) {
            $page = $this->get(route($role.'.login'))->assertOk();

            $page->assertSee(__('demo.'.$role.'_button'));
            $page->assertSee('action="'.route('demo.login', ['role' => $role]).'"', false);

            // Nothing on the page names the account, so nothing on it can be
            // edited into a different one.
            $page->assertDontSee(config('demo.accounts.'.$role.'.email'));
        }
    }

    public function test_each_button_signs_its_account_in_on_its_own_guard(): void
    {
        config(['demo.enabled' => true]);
        $this->seed();

        $student = Student::where('email', config('demo.accounts.student.email'))->firstOrFail();
        $this->post(route('demo.login', ['role' => 'student']))
            ->assertRedirect(route('student.enrollments'));
        $this->assertAuthenticatedAs($student, 'student');
        $this->get(route('student.enrollments'))->assertOk();

        $admin = Admin::where('email', config('demo.accounts.admin.email'))->firstOrFail();
        $this->post(route('demo.login', ['role' => 'admin']))
            ->assertRedirect(route('admin.home'));
        $this->assertAuthenticatedAs($admin, 'admin');
        $this->get(route('admin.home'))->assertOk();

        $trainer = Trainer::where('email', config('demo.accounts.trainer.email'))->firstOrFail();
        $this->post(route('demo.login', ['role' => 'trainer']))
            ->assertRedirect(route('trainer.dashboard'));
        $this->assertAuthenticatedAs($trainer, 'trainer');
        $this->get(route('trainer.dashboard'))->assertOk();
    }

    public function test_a_demo_account_may_look_but_not_change_anything(): void
    {
        config(['demo.enabled' => true]);
        $this->seed();

        $this->actingAs(Student::where('email', config('demo.accounts.student.email'))->firstOrFail(), 'student');

        // Reading is the point of the demo.
        $this->get(route('student.enrollments'))->assertOk();

        // Writing is not, and the answer says so instead of failing quietly.
        // It is the demo's own page, not the site's generic 403.
        $this->post(route('student.profile.update'), [])
            ->assertForbidden()
            ->assertSee(__('errors.demo_read_only.heading'));

        // Leaving is still allowed: a visitor who cannot sign out is worse than
        // one who cannot enrol.
        $this->post(route('student.logout'))->assertRedirect(route('student.login'));
    }

    public function test_the_rule_covers_the_other_two_areas_too(): void
    {
        config(['demo.enabled' => true]);
        $this->seed();

        $this->actingAs(Admin::where('email', config('demo.accounts.admin.email'))->firstOrFail(), 'admin');
        $this->post(route('admin.settings.academy.update'), [])->assertForbidden();

        $this->actingAs(Trainer::where('email', config('demo.accounts.trainer.email'))->firstOrFail(), 'trainer');
        $this->post(route('trainer.courses.store'), [])->assertForbidden();
    }

    public function test_a_student_who_is_not_a_demo_account_is_left_alone(): void
    {
        config(['demo.enabled' => true]);
        $this->seed();

        $this->actingAs(Student::factory()->create(), 'student');

        $response = $this->post(route('student.profile.update'), []);

        $this->assertNotSame(403, $response->status());
    }

    public function test_the_rule_is_off_while_the_switch_is_off(): void
    {
        config(['demo.enabled' => false]);
        $this->seed();

        $this->actingAs(Student::where('email', config('demo.accounts.student.email'))->firstOrFail(), 'student');

        $response = $this->post(route('student.profile.update'), []);

        $this->assertNotSame(403, $response->status());
    }

    public function test_a_switch_with_no_seeded_account_says_so_in_each_area(): void
    {
        config(['demo.enabled' => true]);

        // A copy of the site with the switch on but no demo rows. The message
        // has to survive the hop from this route into an area's own sign-in
        // page, which is where the site's other form state is dropped.
        foreach (['student', 'trainer', 'admin'] as $role) {
            $this->post(route('demo.login', ['role' => $role]))
                ->assertRedirect(route($role.'.login'))
                ->assertSessionHasErrors('email');

            $this->assertGuest($role);
            $this->get(route($role.'.login'))->assertSee(__('demo.account_missing'));
        }
    }

    public function test_an_area_that_is_not_one_of_the_three_is_not_a_route(): void
    {
        config(['demo.enabled' => true]);

        $this->post('/demo/login/teacher')->assertNotFound();
    }

    public function test_the_old_demo_page_forwards_to_the_student_sign_in(): void
    {
        // The address is in links that are already out there, so it forwards
        // rather than answering 404 - with the switch on or off.
        foreach ([true, false] as $enabled) {
            config(['demo.enabled' => $enabled]);

            $this->get('/demo')->assertRedirect(route('student.login'));
        }
    }
}
