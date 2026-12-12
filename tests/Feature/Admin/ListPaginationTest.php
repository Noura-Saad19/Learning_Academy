<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Course;
use App\Models\Review;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListPaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_management_list_shows_fifteen_rows_and_pages_the_rest(): void
    {
        $this->signInAsAdmin();

        // Each list is checked straight after its own rows are made: the course
        // factory brings a category and a trainer with every course.
        foreach ([
            ['cats', Category::class, 'cats'],
            ['trainers', Trainer::class, 'trainers'],
            ['students', Student::class, 'students'],
            ['courses', Course::class, 'courses'],
        ] as [$section, $model, $collection]) {
            $model::factory()->count(17)->create();

            $first = $this->get(route('admin.'.$section.'.index'));
            $first->assertOk();
            $first->assertViewHas($collection, function ($rows) {
                return $rows->total() === 17 && $rows->count() === 15 && $rows->lastPage() === 2;
            });
            $first->assertSee('class="pager"', false);

            $second = $this->get(route('admin.'.$section.'.index', ['page' => 2]));
            $second->assertOk();
            $second->assertViewHas($collection, function ($rows) {
                return $rows->currentPage() === 2 && $rows->count() === 2;
            });
        }
    }

    public function test_the_two_queues_show_the_same_pager(): void
    {
        $this->signInAsAdmin();

        Review::factory()->count(16)->create();
        $reviews = $this->get(route('admin.reviews.index'));
        $reviews->assertOk();
        $reviews->assertViewHas('reviews', fn ($rows) => $rows->count() === 15 && $rows->lastPage() === 2);
        $reviews->assertSee('class="pager"', false);
        $reviews->assertSee('Showing 1 to 15 of 16');

        $course = Course::factory()->create();

        for ($i = 1; $i <= 16; $i++) {
            Student::factory()->create()->courses()->attach($course->id, ['status' => 'pending']);
        }

        $requests = $this->get(route('admin.requests.index'));
        $requests->assertOk();
        $requests->assertViewHas('requests', fn ($rows) => $rows->count() === 15 && $rows->lastPage() === 2);
        $requests->assertSee('class="pager"', false);
    }

    public function test_the_pager_keeps_the_search_and_the_filters(): void
    {
        $this->signInAsAdmin();

        Student::factory()->count(17)->create(['name' => 'Needle Student']);

        $response = $this->get(route('admin.students.index', ['q' => 'Needle', 'status' => 'active']));
        $response->assertOk();
        $response->assertSee('q=Needle', false);
        $response->assertSee('status=active', false);
        $response->assertSee('page=2', false);

        // The second page still answers the same search and filter.
        $second = $this->get(route('admin.students.index', ['q' => 'Needle', 'status' => 'active', 'page' => 2]));
        $second->assertOk();
        $second->assertViewHas('students', fn ($rows) => $rows->currentPage() === 2 && $rows->count() === 2);
        $second->assertSee('q=Needle', false);
    }

    public function test_a_list_that_fits_on_one_page_shows_no_pager(): void
    {
        $this->signInAsAdmin();

        Student::factory()->count(15)->create();

        $this->get(route('admin.students.index'))
            ->assertOk()
            ->assertDontSee('class="pager"', false);
    }

    public function test_the_pager_speaks_the_page_language(): void
    {
        $this->signInAsAdmin();

        Student::factory()->count(16)->create();

        $this->withSession(['locale' => 'ar'])
            ->get(route('admin.students.index'))
            ->assertOk()
            ->assertSee('عرض 1 إلى 15 من 16')
            ->assertSee('صفحة 1 من 2')
            ->assertSee('التالي');
    }
}
