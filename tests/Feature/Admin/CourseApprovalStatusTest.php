<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Course;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The course list says which of three states a course is in.
 *
 * A trainer's course that no admin has read yet used to be labelled "Active"
 * with a View button, and the button opened a 404: the course is not on the
 * site until it is approved. It is now labelled for what it is, and it has no
 * public page to open.
 */
class CourseApprovalStatusTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
        $this->signInAsAdmin();
    }

    private function course(array $attributes = []): Course
    {
        return Course::factory()->create(array_merge([
            'category_id' => Category::factory(),
            'trainer_id' => Trainer::factory(),
            'name' => 'Waiting Course',
        ], $attributes));
    }

    public function test_a_course_waiting_for_approval_is_labelled_and_has_no_view_link(): void
    {
        $course = $this->course(['approved_at' => null]);

        $response = $this->get(route('admin.courses.index'))->assertOk();

        $response->assertSee('<span class="badge bg-warning text-dark">'.__('common.waiting_for_approval').'</span>', false);
        // No public page is offered while it is waiting: neither the View
        // button nor the name links to a course the site does not carry.
        $response->assertDontSee(route('front.show', [$course->category_id, $course->id]));
    }

    public function test_an_approved_course_is_active_and_has_its_view_link(): void
    {
        $course = $this->course(['approved_at' => now()]);

        $response = $this->get(route('admin.courses.index'))->assertOk();

        $response->assertSee('<span class="badge bg-success">'.__('common.active').'</span>', false);
        $response->assertDontSee('badge bg-warning', false);
        $response->assertSee(route('front.show', [$course->category_id, $course->id]));
    }

    public function test_the_status_filter_keeps_the_three_states_apart(): void
    {
        $waiting = $this->course(['name' => 'Waiting One', 'approved_at' => null]);
        $approved = $this->course(['name' => 'Approved One', 'approved_at' => now()]);
        $archived = $this->course(['name' => 'Archived One', 'archived_at' => now()]);

        $this->get(route('admin.courses.index', ['status' => 'waiting']))
            ->assertOk()
            ->assertSee('Waiting One')
            ->assertDontSee('Approved One')
            ->assertDontSee('Archived One');

        $this->get(route('admin.courses.index', ['status' => 'active']))
            ->assertOk()
            ->assertSee('Approved One')
            ->assertDontSee('Waiting One')
            ->assertDontSee('Archived One');

        $this->get(route('admin.courses.index', ['status' => 'archived']))
            ->assertOk()
            ->assertSee('Archived One')
            ->assertDontSee('Waiting One')
            ->assertDontSee('Approved One');
    }
}
