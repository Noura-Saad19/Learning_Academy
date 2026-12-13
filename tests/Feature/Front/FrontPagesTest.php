<?php

namespace Tests\Feature\Front;

use App\Models\Category;
use App\Models\Course;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_the_homepage_renders_the_banner_and_the_latest_courses(): void
    {
        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);

        $response = $this->get(route('front.homepage'));

        $response->assertOk();
        $response->assertSee('LEARNING ACADEMY, GIZA');
        $response->assertSee('Laravel From Scratch');
        $response->assertSee($course->trainer->name);
    }

    public function test_the_homepage_counts_courses_trainers_and_students(): void
    {
        Course::factory()->count(3)->create();

        $response = $this->get(route('front.homepage'));

        $response->assertOk();
        $response->assertViewHas('courses_count', 3);
        $response->assertViewHas('trainers_count', 3);
    }

    public function test_a_category_page_that_does_not_exist_is_not_found(): void
    {
        $this->get(route('front.courses.category', 999))->assertNotFound();
    }

    public function test_a_course_page_shows_the_course(): void
    {
        $course = Course::factory()->create([
            'name' => 'PHP Basics',
            'desc' => 'Everything about the PHP language.',
        ]);

        $response = $this->get(route('front.show', [$course->category_id, $course->id]));

        $response->assertOk();
        $response->assertSee('PHP Basics');
        $response->assertSee('Everything about the PHP language.');
        $response->assertSee($course->trainer->name);
    }

    public function test_the_contact_page_shows_the_site_details(): void
    {
        $response = $this->get(route('front.contact'));

        $response->assertOk();
        $response->assertSee('50 El-Nozha, Pyramids Gardens');
    }

    public function test_the_layout_shows_the_academy_mark_on_every_front_page(): void
    {
        // Nothing uploaded yet, so the name stands as the mark on every page.
        $this->get(route('front.homepage'))->assertSee('brand-monogram', false);
        $this->get(route('front.contact'))->assertSee('brand-monogram', false);
    }

    public function test_a_trainer_without_courses_does_not_break_the_homepage(): void
    {
        Trainer::factory()->create();

        $this->get(route('front.homepage'))->assertOk();
    }
}
