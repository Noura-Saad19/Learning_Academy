<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Course;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Where the language switcher sends the visitor back to.
 *
 * It used to follow the session's "last page", which in the student area is the
 * notification feed the page polls every few seconds: the switcher answered with
 * raw JSON. It now follows the page the browser says it is on, and only when
 * that page is a page of this site.
 */
class LanguageSwitchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_it_returns_to_the_page_the_switcher_was_clicked_on(): void
    {
        $category = Category::factory()->create(['name' => 'Programming']);
        $course = Course::factory()->create(['category_id' => $category->id]);
        $page = route('front.show', [$category->id, $course->id]);

        $this->withHeaders(['referer' => $page])
            ->get(route('language.switch', 'ar'))
            ->assertRedirect($page);
    }

    public function test_a_filter_in_the_address_is_kept(): void
    {
        $category = Category::factory()->create(['name' => 'Programming']);
        $page = route('front.courses.category', $category->id).'?q=php';

        $this->withHeaders(['referer' => $page])
            ->get(route('language.switch', 'ar'))
            ->assertRedirect($page);
    }

    public function test_the_student_notification_feed_is_never_the_page_it_returns_to(): void
    {
        $student = Student::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($student, 'student');

        // The poller asks the feed, which is what the session's last address
        // used to hold.
        $this->get(route('student.notifications.feed'))->assertOk();

        $this->withHeaders(['referer' => route('student.notifications.feed')])
            ->get(route('language.switch', 'ar').'?area=student')
            ->assertRedirect(route('student.enrollments'));
    }

    public function test_with_no_page_behind_it_the_switch_goes_to_the_areas_own_start(): void
    {
        $this->get(route('language.switch', 'ar').'?area=student')
            ->assertRedirect(route('student.enrollments'));

        $this->get(route('language.switch', 'ar').'?area=admin')
            ->assertRedirect(route('admin.home'));

        $this->get(route('language.switch', 'ar').'?area=trainer')
            ->assertRedirect(route('trainer.dashboard'));

        $this->get(route('language.switch', 'ar'))
            ->assertRedirect(route('front.homepage'));
    }

    public function test_a_page_on_another_site_is_not_followed(): void
    {
        $this->withHeaders(['referer' => 'https://evil.example/phish'])
            ->get(route('language.switch', 'ar'))
            ->assertRedirect(route('front.homepage'));
    }

    public function test_the_switcher_does_not_send_the_visitor_round_in_a_circle(): void
    {
        $this->withHeaders(['referer' => route('language.switch', 'en')])
            ->get(route('language.switch', 'ar'))
            ->assertRedirect(route('front.homepage'));
    }

    public function test_the_language_actually_changes_for_the_area_it_was_clicked_in(): void
    {
        $category = Category::factory()->create(['name' => 'Programming', 'name_ar' => 'البرمجة']);

        $this->withHeaders(['referer' => route('front.courses.category', $category->id)])
            ->get(route('language.switch', 'ar'))
            ->assertRedirect(route('front.courses.category', $category->id));

        $this->get(route('front.courses.category', $category->id))
            ->assertOk()
            ->assertSee('البرمجة');
    }
}
