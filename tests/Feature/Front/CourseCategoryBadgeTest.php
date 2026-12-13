<?php

namespace Tests\Feature\Front;

use App\Models\Category;
use App\Models\Course;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * The category badge on a course card is a label.
 *
 * It says which category the course belongs to. It is not a way to navigate,
 * for a visitor or for a signed-in student: the card already carries the
 * course's own link, and a second link next to it is one a reader hits by
 * mistake.
 */
class CourseCategoryBadgeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_the_category_badge_is_text_and_never_a_link_on_both_course_lists(): void
    {
        $category = Category::factory()->create(['name' => 'Programming']);
        Course::factory()->create(['category_id' => $category->id]);

        $student = Student::create([
            'name' => 'Mona',
            'email' => 'mona@example.com',
            'password' => Hash::make('secret-password'),
            'email_verified_at' => now(),
        ]);

        $lists = [route('front.homepage'), route('front.courses.category', $category->id)];
        $anchor = '<a href="'.route('front.courses.category', $category->id).'" class="btn_4">';

        foreach ($lists as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('<span class="btn_4">Programming</span>', false)
                ->assertDontSee($anchor, false);
        }

        foreach ($lists as $url) {
            $this->actingAs($student, 'student')
                ->get($url)
                ->assertOk()
                ->assertSee('<span class="btn_4">Programming</span>', false)
                ->assertDontSee($anchor, false);
        }
    }
}
