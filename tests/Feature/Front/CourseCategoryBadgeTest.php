<?php

namespace Tests\Feature\Front;

use App\Models\Category;
use App\Models\Course;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CourseCategoryBadgeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_a_visitor_sees_course_category_badges_as_non_focusable_text_on_both_course_lists(): void
    {
        $category = Category::factory()->create(['name' => 'Programming']);
        Course::factory()->create(['category_id' => $category->id]);

        foreach ([route('front.homepage'), route('front.category', $category->id)] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('<span class="btn_4">Programming</span>', false)
                ->assertDontSee('<a href="'.route('front.category', $category->id).'" class="btn_4">Programming</a>', false);
        }
    }

    public function test_a_signed_in_student_sees_course_category_badges_link_to_the_category_on_both_course_lists(): void
    {
        $category = Category::factory()->create(['name' => 'Programming']);
        Course::factory()->create(['category_id' => $category->id]);
        $student = Student::create([
            'name' => 'Mona',
            'email' => 'mona@example.com',
            'password' => Hash::make('secret-password'),
            'email_verified_at' => now(),
        ]);
        $badge = '<a href="'.route('front.category', $category->id).'" class="btn_4">Programming</a>';

        foreach ([route('front.homepage'), route('front.category', $category->id)] as $url) {
            $this->actingAs($student, 'student')
                ->get($url)
                ->assertOk()
                ->assertSee($badge, false)
                ->assertDontSee('<span class="btn_4">Programming</span>', false);
        }
    }
}
