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
 * two things that make it safe to leave on a demo copy - the door does not
 * exist while DEMO_MODE is off, and it opens only the configured account.
 * What an account it opens may then change is
 * Tests\Feature\DemoWriteGuardTest's subject.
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
