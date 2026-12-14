<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Course;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The selects that carry a search box.
 *
 * The page still prints the plain select with every option in it, so the form
 * works with JavaScript off; the attributes beside it are what the script uses
 * to turn it into a search. Each one points at the endpoint that serves the same
 * list the page would have offered.
 */
class SearchableSelectTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_course_form_offers_a_search_box_for_its_category_and_trainer(): void
    {
        $this->signInAsAdmin();

        Category::factory()->create(['name' => 'Design']);
        Trainer::factory()->create(['name' => 'Hala Mansour']);

        $response = $this->get(route('admin.courses.create'))->assertOk();

        // the plain select is still there, with its options: that is the no-JS page
        $response->assertSee('name="category_id"', false);
        $response->assertSee('Design');
        $response->assertSee('name="trainer_id"', false);
        $response->assertSee('Hala Mansour');

        // and each one names the endpoint that serves the same list
        $response->assertSee('data-searchable', false);
        $response->assertSee(e(route('admin.search.categories')), false);
        $response->assertSee(e(route('admin.search.trainers')), false);
    }

    public function test_the_assign_course_form_searches_the_same_courses_it_lists(): void
    {
        $this->signInAsAdmin();

        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $student = \App\Models\Student::factory()->create();

        $this->get(route('admin.students.addCourse', $student->id))
            ->assertOk()
            ->assertSee('Laravel From Scratch')
            ->assertSee(e(route('admin.search.courses')), false);
    }

    public function test_a_list_filter_bar_searches_its_own_column(): void
    {
        $this->signInAsAdmin();

        Category::factory()->create(['name' => 'Design']);
        Course::factory()->create(['name' => 'Laravel From Scratch']);

        // the courses list filters by category, the requests queue by course
        $this->get(route('admin.courses.index'))
            ->assertOk()
            ->assertSee(e(route('admin.search.categories')), false);

        $this->get(route('admin.requests.index'))
            ->assertOk()
            ->assertSee(e(route('admin.search.courses')), false);
    }
}
