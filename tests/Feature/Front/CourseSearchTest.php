<?php

namespace Tests\Feature\Front;

use App\Models\Category;
use App\Models\Course;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseSearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_the_category_page_lists_its_courses(): void
    {
        $category = Category::factory()->create(['name' => 'Programming']);

        $this->courseIn($category, 'Laravel From Scratch');
        $this->courseIn($category, 'Advanced PHP');

        $response = $this->get(route('front.courses.category', $category->id));

        $response->assertOk();
        $response->assertSee('Laravel From Scratch');
        $response->assertSee('Advanced PHP');
        $response->assertSee('Search by course name');
    }

    public function test_searching_by_name_narrows_the_listing(): void
    {
        $category = Category::factory()->create();
        $this->courseIn($category, 'Laravel From Scratch');
        $this->courseIn($category, 'Advanced PHP');

        $response = $this->get(route('front.courses.category', ['id' => $category->id, 'q' => 'laravel']));

        $response->assertOk();
        $response->assertSee('Laravel From Scratch');
        $response->assertDontSee('Advanced PHP');
    }

    public function test_search_ignores_case_and_extra_spaces(): void
    {
        $category = Category::factory()->create();
        $this->courseIn($category, 'Laravel From Scratch');

        $response = $this->get(route('front.courses.category', ['id' => $category->id, 'q' => '  LARAVEL   from  ']));

        $response->assertOk();
        $response->assertSee('Laravel From Scratch');
    }

    public function test_searching_does_not_reach_other_categories(): void
    {
        $programming = Category::factory()->create();
        $design = Category::factory()->create();

        $this->courseIn($programming, 'Laravel From Scratch');
        $this->courseIn($design, 'Laravel For Designers');

        $response = $this->get(route('front.courses.category', ['id' => $programming->id, 'q' => 'laravel']));

        $response->assertOk();
        $response->assertSee('Laravel From Scratch');
        $response->assertDontSee('Laravel For Designers');
    }

    public function test_the_trainer_filter_narrows_the_listing(): void
    {
        $category = Category::factory()->create();
        $mona = Trainer::factory()->create(['name' => 'Mona Trainer']);
        $omar = Trainer::factory()->create(['name' => 'Omar Trainer']);

        $this->courseIn($category, 'Laravel From Scratch', $mona);
        $this->courseIn($category, 'Advanced PHP', $omar);

        $response = $this->get(route('front.courses.category', ['id' => $category->id, 'trainer_id' => $mona->id]));

        $response->assertOk();
        $response->assertSee('Laravel From Scratch');
        $response->assertDontSee('Advanced PHP');
    }

    public function test_the_name_and_trainer_filters_work_together(): void
    {
        $category = Category::factory()->create();
        $mona = Trainer::factory()->create();
        $omar = Trainer::factory()->create();

        $this->courseIn($category, 'Laravel Basics', $mona);
        $this->courseIn($category, 'Laravel Advanced', $omar);

        $response = $this->get(route('front.courses.category', [
            'id' => $category->id,
            'q' => 'laravel',
            'trainer_id' => $mona->id,
        ]));

        $response->assertOk();
        $response->assertSee('Laravel Basics');
        $response->assertDontSee('Laravel Advanced');
    }

    public function test_wildcards_in_the_search_are_plain_text(): void
    {
        $category = Category::factory()->create();
        $this->courseIn($category, 'Laravel From Scratch');
        $this->courseIn($category, '100% Laravel');

        $response = $this->get(route('front.courses.category', ['id' => $category->id, 'q' => '%']));

        $response->assertOk();
        $response->assertSee('100% Laravel');
        $response->assertDontSee('Laravel From Scratch');
    }

    public function test_a_search_without_matches_shows_the_empty_state(): void
    {
        $category = Category::factory()->create();
        $this->courseIn($category, 'Laravel From Scratch');

        $response = $this->get(route('front.courses.category', ['id' => $category->id, 'q' => 'cooking']));

        $response->assertOk();
        $response->assertSee('No course matches these filters yet.');
        $response->assertDontSee('Laravel From Scratch');
    }

    public function test_choosing_another_category_moves_to_that_category_and_keeps_the_search(): void
    {
        $programming = Category::factory()->create();
        $design = Category::factory()->create();

        $response = $this->get(route('front.courses.category', [
            'id' => $programming->id,
            'category_id' => $design->id,
            'q' => 'laravel',
        ]));

        $response->assertRedirect(route('front.courses.category', ['id' => $design->id, 'q' => 'laravel']));
    }

    public function test_an_unknown_trainer_is_rejected(): void
    {
        $category = Category::factory()->create();

        $response = $this->get(route('front.courses.category', ['id' => $category->id, 'trainer_id' => 999]));

        $response->assertRedirect();
        $response->assertSessionHasErrorsIn('front', 'trainer_id');
    }

    public function test_a_search_longer_than_hundred_characters_is_rejected(): void
    {
        $category = Category::factory()->create();

        $response = $this->get(route('front.courses.category', ['id' => $category->id, 'q' => str_repeat('a', 101)]));

        $response->assertRedirect();
        $response->assertSessionHasErrorsIn('front', 'q');
    }

    private function courseIn(Category $category, string $name, ?Trainer $trainer = null): Course
    {
        return Course::factory()->create([
            'category_id' => $category->id,
            'trainer_id' => $trainer === null ? Trainer::factory()->create()->id : $trainer->id,
            'name' => $name,
        ]);
    }
}
