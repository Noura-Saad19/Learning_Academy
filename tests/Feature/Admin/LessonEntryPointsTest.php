<?php

namespace Tests\Feature\Admin;

use App\Models\Course;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The way in to a course's lessons from the pages the admin already uses.
 *
 * The lessons page existed with nothing linking to it: the content could be
 * reached by typing the address and by nothing else, which is why the academy
 * asked where course content is uploaded from.
 */
class LessonEntryPointsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_the_course_list_links_to_the_lessons_of_each_course(): void
    {
        $this->signInAsAdmin();
        $course = Course::factory()->create(['name' => 'Laravel From The Start']);

        $response = $this->get(route('admin.courses.index'));

        $response->assertOk();
        $response->assertSee(route('admin.lessons.index', $course->id), false);
        $response->assertSee(__('admin.courses.lessons'));
    }

    public function test_the_course_edit_page_links_to_the_lessons_too(): void
    {
        $this->signInAsAdmin();
        $course = Course::factory()->create();

        $response = $this->get(route('admin.courses.edit', $course->id));

        $response->assertOk();
        $response->assertSee(route('admin.lessons.index', $course->id), false);
        $response->assertSee(__('admin.courses.lessons_hint'));
    }

    public function test_the_lessons_page_is_where_a_lesson_is_added(): void
    {
        $this->signInAsAdmin();
        $course = Course::factory()->create(['name' => 'Laravel From The Start']);

        $response = $this->get(route('admin.lessons.index', $course->id));

        $response->assertOk();
        $response->assertSee(route('admin.lessons.create', $course->id), false);
    }
}
