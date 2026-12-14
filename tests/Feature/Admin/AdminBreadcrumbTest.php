<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The trail at the top of a dashboard page.
 *
 * Every step that leads somewhere is a link, and only the page being read is
 * plain text. The edit screens name the record in brackets on the Edit step, so
 * the last thing in the trail is what the page does rather than a bare name
 * that could belong to any screen.
 */
class AdminBreadcrumbTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_a_trainers_edit_page_links_the_section_and_ends_on_edit(): void
    {
        $this->signInAsAdmin();
        $trainer = Trainer::factory()->create(['name' => 'Demo Trainer']);

        $html = $this->get(route('admin.trainers.edit', $trainer->id))->assertOk()->getContent();

        $this->assertStringContainsString('admin-breadcrumb', $html);
        $this->assertStringContainsString('<a href="'.route('admin.trainers.index').'">'.__('admin.trainers.title').'</a>', $html);
        $this->assertStringContainsString('<span aria-current="page">Edit (Demo Trainer)</span>', $html);
    }

    public function test_a_courses_edit_page_carries_the_same_shape(): void
    {
        $this->signInAsAdmin();
        $course = Course::factory()->create(['name' => 'Advanced PHP']);

        $html = $this->get(route('admin.courses.edit', $course->id))->assertOk()->getContent();

        $this->assertStringContainsString('<a href="'.route('admin.courses.index').'">'.__('admin.courses.title').'</a>', $html);
        $this->assertStringContainsString('<span aria-current="page">Edit (Advanced PHP)</span>', $html);
    }

    public function test_a_students_edit_page_carries_the_same_shape(): void
    {
        $this->signInAsAdmin();
        $student = Student::factory()->create(['name' => 'Mona Ibrahim']);

        $html = $this->get(route('admin.students.edit', $student->id))->assertOk()->getContent();

        $this->assertStringContainsString('<a href="'.route('admin.students.index').'">'.__('admin.students.title').'</a>', $html);
        $this->assertStringContainsString('<span aria-current="page">Edit (Mona Ibrahim)</span>', $html);
    }

    public function test_a_lesson_edit_page_links_the_course_it_belongs_to(): void
    {
        $this->signInAsAdmin();
        $course = Course::factory()->create(['name' => 'Advanced PHP']);
        $lesson = Lesson::factory()->create([
            'course_id' => $course->id,
            'title' => 'Working with Eloquent',
        ]);

        $html = $this->get(route('admin.lessons.edit', [$course->id, $lesson->id]))->assertOk()->getContent();

        $this->assertStringContainsString('<a href="'.route('admin.courses.index').'">'.__('admin.courses.title').'</a>', $html);
        $this->assertStringContainsString('<a href="'.route('admin.lessons.index', $course->id).'">Advanced PHP</a>', $html);
        $this->assertStringContainsString('<span aria-current="page">'.__('admin.lessons.edit_title').' (Working with Eloquent)</span>', $html);
    }

    public function test_a_coupon_create_page_links_the_coupon_list(): void
    {
        $this->signInAsAdmin();

        $html = $this->get(route('admin.coupons.create'))->assertOk()->getContent();

        $this->assertStringContainsString('<a href="'.route('admin.coupons.index').'">'.__('admin.coupons.title').'</a>', $html);
        $this->assertStringContainsString('<span aria-current="page">'.__('admin.coupons.new_title').'</span>', $html);
    }

    public function test_a_create_page_links_the_list_it_adds_to(): void
    {
        $this->signInAsAdmin();

        $html = $this->get(route('admin.trainers.create'))->assertOk()->getContent();

        $this->assertStringContainsString('<a href="'.route('admin.trainers.index').'">'.__('admin.trainers.title').'</a>', $html);
        $this->assertStringContainsString('<span aria-current="page">'.__('admin.trainers.create_title').'</span>', $html);
    }

    public function test_the_trail_is_arabic_on_an_arabic_page(): void
    {
        $this->signInAsAdmin();
        $trainer = Trainer::factory()->create(['name' => 'Demo Trainer']);

        $html = $this->withSession(['locale' => 'ar'])
            ->get(route('admin.trainers.edit', $trainer->id))->assertOk()->getContent();

        $this->assertStringContainsString('aria-label="'.__('admin.breadcrumb.label').'"', $html);
        $this->assertStringContainsString('تعديل (Demo Trainer)', $html);
    }

    public function test_a_long_name_stays_inside_the_trail(): void
    {
        $this->signInAsAdmin();
        $long = str_repeat('Very Long Academy Course Name ', 4);
        $course = Course::factory()->create(['name' => trim($long)]);

        $html = $this->get(route('admin.courses.edit', $course->id))->assertOk()->getContent();

        // The name is in the current crumb, and the sheet cuts it rather than
        // letting it push the bar onto a second line.
        $this->assertStringContainsString('Edit ('.trim($long).')', $html);

        $sheet = file_get_contents(public_path('admin/css/admin.css'));
        $this->assertMatchesRegularExpression('/\.admin-breadcrumb \[aria-current="page"\]\s*\{[^}]*text-overflow:\s*ellipsis/s', $sheet);
        $this->assertMatchesRegularExpression('/\.admin-breadcrumb \[aria-current="page"\]\s*\{[^}]*white-space:\s*nowrap/s', $sheet);
    }
}
