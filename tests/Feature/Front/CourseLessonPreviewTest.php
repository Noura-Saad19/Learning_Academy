<?php

namespace Tests\Feature\Front;

use App\Models\Course;
use App\Models\Lesson;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * What the public course page says about lessons.
 *
 * A visitor is shown the syllabus: how many lessons there are and what they are
 * called, in order, so the course can be judged before anyone signs up. What
 * they are not shown is the content of a lesson - that stays behind the
 * enrolment check - and a lesson the trainer has not published yet is not named
 * at all. The one lesson marked as a taster is the only row that links
 * anywhere, and it links to the lesson page, which asks a visitor to sign in.
 */
class CourseLessonPreviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_the_public_page_lists_the_syllabus_and_never_the_content(): void
    {
        $course = Course::factory()->create(['name' => 'Laravel Basics']);
        $preview = Lesson::factory()->for($course)->create([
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
            // the syllabus: both published lessons are named, in order
            ->assertSee('A preview lesson')
            ->assertSee('A published lesson')
            // a draft is not published, so it is not part of the syllabus
            ->assertDontSee('An unpublished draft')
            // and no lesson's content is ever on this page
            ->assertDontSee('This body is paid content')
            ->assertDontSee('Also paid, also never here.')
            // only the taster links anywhere
            ->assertSee(route('student.lessons.show', $preview->id))
            ->assertSee(__('front.course.lesson_preview_link'));
    }

    public function test_a_visitor_who_opens_the_preview_is_asked_to_sign_in(): void
    {
        $course = Course::factory()->create();
        $lesson = Lesson::factory()->for($course)->create([
            'position' => 1,
            'visibility' => Lesson::VISIBILITY_PREVIEW,
            'kind' => Lesson::KIND_TEXT,
            'body' => 'Preview body.',
        ]);

        $this->get(route('student.lessons.show', $lesson->id))
            ->assertRedirect(route('student.login'));
    }

    public function test_a_course_without_lessons_says_the_list_is_not_there_yet(): void
    {
        $course = Course::factory()->create();

        $this->get('/category/'.$course->category_id.'/course/'.$course->id)
            ->assertOk()
            ->assertSee(__('front.course.lessons_none'));
    }
}
