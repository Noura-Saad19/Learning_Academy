<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Setting;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The site carries the academy's name, not the theme's, and the pages that say
 * something about the academy say something true.
 */
class BrandingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_every_front_page_titles_itself_after_the_academy(): void
    {
        $course = Course::factory()->create(['name' => 'PHP Basics']);
        $category = $course->category;

        $pages = [
            route('front.homepage') => 'Courses and trainers · Learning Academy',
            route('front.courses.category', $category->id) => $category->name.' courses · Learning Academy',
            route('front.show', [$category->id, $course->id]) => 'PHP Basics · Learning Academy',
            route('front.contact') => 'Contact us · Learning Academy',
            route('student.login') => 'Student login · Learning Academy',
            route('student.register') => 'Create a student account · Learning Academy',
        ];

        foreach ($pages as $url => $title) {
            $html = $this->get($url)->assertOk()->getContent();

            $this->assertStringContainsString('<title>'.$title.'</title>', $html, $url);
            $this->assertStringNotContainsString('<title>Etrain', $html, $url);
        }
    }

    public function test_every_front_page_carries_a_meta_description(): void
    {
        $course = Course::factory()->create(['name' => 'PHP Basics', 'small_desc' => 'Learn PHP from the first line.']);

        $pages = [
            route('front.homepage'),
            route('front.courses.category', $course->category_id),
            route('front.show', [$course->category_id, $course->id]),
            route('front.contact'),
            route('student.login'),
            route('student.register'),
        ];

        foreach ($pages as $url) {
            $html = $this->get($url)->assertOk()->getContent();

            preg_match('/<meta name="description" content="([^"]*)">/', $html, $matches);

            $this->assertNotEmpty($matches[1] ?? '', 'No meta description on '.$url);
            $this->assertGreaterThan(40, strlen($matches[1]), 'Meta description too short on '.$url);
        }
    }

    public function test_the_home_page_is_a_single_html_document_with_no_stray_output(): void
    {
        $html = $this->get(route('front.homepage'))->assertOk()->getContent();

        $this->assertSame(1, substr_count(strtolower($html), '<!doctype'));
        $this->assertSame(1, substr_count(strtolower($html), '<html'));
        $this->assertSame(1, substr_count(strtolower($html), '</html>'));
        $this->assertSame(1, substr_count(strtolower($html), '<body'));

        $this->assertDoesNotMatchRegularExpression('/;\s*<\/body>/', $html);
        $this->assertStringNotContainsString('@yield', $html);
        $this->assertStringNotContainsString('@section', $html);
    }

    public function test_the_home_page_stands_the_academy_name_in_place_of_the_themes_mark(): void
    {
        $html = $this->get(route('front.homepage'))->assertOk()->getContent();

        // The logo the project ships is the theme's own wordmark, not the
        // academy's, so a site that has not uploaded one shows the name as its
        // mark rather than two names disagreeing side by side.
        $this->assertStringNotContainsString('/uploads/settings/logo.png', $html);
        $this->assertStringContainsString('brand-monogram', $html);
        $this->assertStringContainsString('brand-academy">Learning Academy<', $html);
    }

    public function test_an_uploaded_logo_takes_the_place_of_the_name_mark(): void
    {
        Setting::first()->update(['logo' => 'an-uploaded-logo.png']);

        $html = $this->get(route('front.homepage'))->assertOk()->getContent();

        $this->assertStringContainsString('/uploads/settings/an-uploaded-logo.png', $html);
        $this->assertStringContainsString('alt="Learning Academy"', $html);
        $this->assertStringNotContainsString('brand-monogram', $html);
    }

    public function test_the_home_page_no_longer_shows_the_themes_placeholder_copy(): void
    {
        $html = $this->get(route('front.homepage'))->assertOk()->getContent();

        $placeholders = [
            'Awesome',
            'Job Oppurtunity',
            'Set have great you male',
            'Replenish seasons',
            'Stay updated with our latest trends',
            'But when shot real her',
            'tesimonials',
        ];

        foreach ($placeholders as $placeholder) {
            $this->assertStringNotContainsString($placeholder, $html);
        }

        $this->assertStringContainsString('How it <br> works', $html);
        $this->assertStringContainsString('Choose a course. Request a place.', $html);
    }

    public function test_the_home_page_counts_only_students_who_confirmed_their_email(): void
    {
        Student::factory()->count(2)->create(['email_verified_at' => now()]);
        Student::factory()->count(3)->create(['email_verified_at' => null]);

        $response = $this->get(route('front.homepage'));

        $response->assertOk();
        $response->assertViewHas('students_count', 2);
        $response->assertSee('Verified Students');
        $response->assertDontSee('Online Students');
    }

    public function test_admin_pages_are_titled_after_the_academy(): void
    {
        $this->signInAsAdmin();

        $html = $this->get(route('admin.home'))->assertOk()->getContent();

        $this->assertStringContainsString('<title>Dashboard · Learning Academy Admin</title>', $html);
        $this->assertStringNotContainsString('Etrain Admin</title>', $html);
        $this->assertStringContainsString('<meta name="description" content="Learning Academy admin console', $html);
    }

    public function test_the_admin_sign_in_page_is_titled_after_the_academy(): void
    {
        $html = $this->get(route('admin.login'))->assertOk()->getContent();

        $this->assertStringContainsString('<title>Sign in · Learning Academy Admin</title>', $html);
        $this->assertStringContainsString('Learning Academy', $html);
    }

    public function test_no_page_prints_the_placeholder_the_name_is_filled_into(): void
    {
        $course = Course::factory()->create(['name' => 'PHP Basics']);

        $pages = [
            route('front.homepage'),
            route('front.contact'),
            route('front.courses.category', $course->category_id),
            route('front.show', [$course->category_id, $course->id]),
            route('student.login'),
            route('student.register'),
            route('admin.login'),
            route('trainer.login'),
        ];

        foreach ($pages as $url) {
            $this->assertStringNotContainsString(':academy', $this->get($url)->assertOk()->getContent(), $url);
        }

        // and the same pages in Arabic, where the placeholder sits in another sentence
        foreach ([route('front.homepage'), route('front.contact')] as $url) {
            $html = $this->withSession(['locale' => 'ar'])->get($url)->assertOk()->getContent();
            $this->assertStringNotContainsString(':academy', $html, $url.' in Arabic');
        }

        $this->signInAsAdmin();

        foreach ([route('admin.home'), route('admin.settings.academy.edit')] as $url) {
            $this->assertStringNotContainsString(':academy', $this->get($url)->assertOk()->getContent(), $url);
        }
    }

    public function test_empty_admin_tables_explain_what_is_missing(): void
    {
        $this->signInAsAdmin();

        $this->get(route('admin.cats.index'))->assertOk()->assertSee('No categories yet');
        $this->get(route('admin.courses.index'))->assertOk()->assertSee('No courses yet');
        $this->get(route('admin.trainers.index'))->assertOk()->assertSee('No trainers yet');
    }

    public function test_show_courses_says_so_when_a_student_has_none(): void
    {
        $this->signInAsAdmin();

        $student = Student::factory()->create();

        $this->get(route('admin.students.showCourses', $student->id))
            ->assertOk()
            ->assertSee(__('admin.students.no_courses_yet'));
    }
}
