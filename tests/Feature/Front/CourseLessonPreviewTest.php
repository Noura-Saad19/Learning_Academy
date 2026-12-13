<?php

namespace Tests\Feature\Front;

use App\Models\Course;
use App\Models\Lesson;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * What the public course page says about lessons: how many there are, and the
 * titles of the ones marked as a taster. Nothing else, and never the content.
 */
class CourseLessonPreviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_the_public_page_counts_the_lessons_and_names_only_the_previews(): void
    {
        $course = Course::factory()->create(['name' => 'Laravel Basics']);
        Lesson::factory()->for($course)->create([
            'title' => 'A preview lesson',
            'position' => 1,
            'visibility' => Lesson::VISIBILITY_PREVIEW,
            'kind' => Lesson::KIND_TEXT,
            'body' => 'This body is paid content and must never be on the public page.',
        ]);
        Lesson::factory()->for($course)->create([
            'title' => 'A published lesson',
            'position' => 2,
            'visibility' => Lesson::VISIBILITY_PUBLISHED,
            'kind' => Lesson::KIND_TEXT,
            'body' => 'Also paid, also never here.',
        ]);
        Lesson::factory()->for($course)->create([
            'title' => 'An unpublished draft',
            'position' => 3,
            'visibility' => Lesson::VISIBILITY_DRAFT,
        ]);

        $this->get('/category/'.$course->category_id.'/course/'.$course->id)
            ->assertOk()
            ->assertSee(__('front.course.lessons_heading'))
            ->assertSee('2 lessons')
            ->assertSee('A preview lesson')
            // A published lesson is counted and not named; a draft is neither.
            ->assertDontSee('A published lesson')
            ->assertDontSee('An unpublished draft')
            ->assertDontSee('This body is paid content')
            ->assertDontSee('Also paid, also never here.');
    }

    public function test_a_course_without_lessons_says_the_list_is_not_there_yet(): void
    {
        $course = Course::factory()->create();

        $this->get('/category/'.$course->category_id.'/course/'.$course->id)
            ->assertOk()
            ->assertSee(__('front.course.lessons_none'));
    }
}
