<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Course;
use App\Models\Setting;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A course description is text, and it is printed as text.
 *
 * A trainer writes it in a plain textarea, so whatever they type is what a
 * visitor reads. Before this, the course page printed the column raw, which
 * meant a description carrying <script> ran in every browser that opened the
 * page - the admin's included, on the page they approve the course from.
 */
class CourseDescriptionIsEscapedTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    private function courseWith(string $description): Course
    {
        $category = Category::factory()->create(['name' => 'Programming']);
        $trainer = Trainer::factory()->create();

        return Course::factory()->create([
            'name' => 'Laravel From Scratch',
            'category_id' => $category->id,
            'trainer_id' => $trainer->id,
            'approved_at' => now(),
            'desc' => $description,
        ]);
    }

    public function test_a_script_and_an_event_handler_in_a_description_are_inert(): void
    {
        $course = $this->courseWith(
            "Routing, controllers and views.\n"
            ."<script>alert('xss')</script>"
            ."<img src=x onerror=alert('xss')>"
        );

        $html = $this->get(route('front.show', [$course->category_id, $course->id]))
            ->assertOk()
            ->getContent();

        // Nothing the browser would execute or fetch as markup is in the page.
        $this->assertStringNotContainsString('<script>alert', $html);
        $this->assertStringNotContainsString('<img src=x onerror', $html);

        // The same text is still there, as text, so the description still reads.
        $this->assertStringContainsString('&lt;script&gt;alert(&#039;xss&#039;)&lt;/script&gt;', $html);
        $this->assertStringContainsString('&lt;img src=x onerror=alert(&#039;xss&#039;)&gt;', $html);
    }

    public function test_the_line_breaks_a_trainer_typed_are_kept(): void
    {
        $course = $this->courseWith("First line.\nSecond line.");

        $this->get(route('front.show', [$course->category_id, $course->id]))
            ->assertOk()
            ->assertSee('First line.<br', false)
            ->assertSee('Second line.');
    }

    public function test_the_contact_page_builds_its_map_from_the_address_only(): void
    {
        Setting::query()->update([
            'map' => '<iframe src="https://www.google.com/maps/embed?pb=abc" width="600" height="450"'
                .' onload="alert(1)"></iframe><script>alert(2)</script>',
        ]);

        $html = $this->get(route('front.contact'))->assertOk()->getContent();

        $this->assertStringContainsString('src="https://www.google.com/maps/embed?pb=abc"', $html);
        $this->assertStringNotContainsString('onload=', $html);
        $this->assertStringNotContainsString('<script>alert(2)', $html);
    }

    public function test_a_map_from_anywhere_else_is_not_printed_at_all(): void
    {
        Setting::query()->update(['map' => '<iframe src="https://evil.example/maps/embed"></iframe>']);

        $html = $this->get(route('front.contact'))->assertOk()->getContent();

        $this->assertStringNotContainsString('evil.example', $html);
    }
}
