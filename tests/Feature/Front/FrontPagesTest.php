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
        $response->assertSee('EVERY STUDENT YEARNS TO LEARN');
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

    public function test_a_category_page_lists_only_its_own_courses(): void
    {
        $programming = Category::factory()->create(['name' => 'programming']);
        $medical = Category::factory()->create(['name' => 'medical']);
        Course::factory()->create(['category_id' => $programming->id, 'name' => 'PHP Basics']);
        Course::factory()->create(['category_id' => $medical->id, 'name' => 'First Aid']);

        $response = $this->get(route('front.category', $programming->id));

        $response->assertOk();
        $response->assertSee('PHP Basics');
        $response->assertDontSee('First Aid');
    }

    public function test_a_category_page_that_does_not_exist_is_not_found(): void
    {
        $this->get(route('front.category', 999))->assertNotFound();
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

    public function test_the_layout_shows_the_site_logo_on_every_front_page(): void
    {
        $this->get(route('front.homepage'))->assertSee('/uploads/settings/logo.png', false);
        $this->get(route('front.contact'))->assertSee('/uploads/settings/logo.png', false);
    }

    public function test_a_trainer_without_courses_does_not_break_the_homepage(): void
    {
        Trainer::factory()->create();

        $this->get(route('front.homepage'))->assertOk();
    }
}
