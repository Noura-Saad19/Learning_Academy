<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Course;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * A course and a category can have an Arabic name of their own.
 *
 * The Arabic name is what an Arabic page prints; an empty one falls back to the
 * plain name, so every row written before these columns existed keeps reading
 * exactly as it did and nothing has to be retyped.
 */
class ArabicNamesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_an_arabic_page_prints_the_arabic_name_and_an_english_one_does_not(): void
    {
        $category = Category::factory()->create(['name' => 'Programming', 'name_ar' => 'البرمجة']);
        Course::factory()->create([
            'name' => 'Laravel From Scratch',
            'name_ar' => 'لارافيل من الصفر',
            'category_id' => $category->id,
        ]);

        // the reader switches the site's language the way a person does
        $this->get(route('language.switch', 'ar'))->assertRedirect();

        $this->get(route('front.courses.category', $category->id))
            ->assertOk()
            ->assertSee('لارافيل من الصفر')
            ->assertSee('البرمجة');

        $this->get(route('language.switch', 'en'))->assertRedirect();

        $this->get(route('front.courses.category', $category->id))
            ->assertOk()
            ->assertSee('Laravel From Scratch')
            ->assertDontSee('لارافيل من الصفر');
    }

    public function test_an_empty_arabic_name_falls_back_to_the_plain_one(): void
    {
        $category = Category::factory()->create(['name' => 'Programming', 'name_ar' => null]);
        $course = Course::factory()->create([
            'name' => 'Laravel From Scratch',
            'name_ar' => '   ',
            'category_id' => $category->id,
        ]);

        app()->setLocale('ar');

        $this->assertSame('Laravel From Scratch', $course->displayName());
        $this->assertSame('Programming', $category->displayName());

        app()->setLocale('en');
    }

    public function test_the_admin_forms_write_both_names(): void
    {
        $this->signInAsAdmin();

        $this->post(route('admin.cats.store'), [
            'name' => 'Design',
            'name_ar' => 'التصميم',
        ])->assertRedirect(route('admin.cats.index'))->assertSessionHasNoErrors();

        $category = Category::where('name', 'Design')->firstOrFail();
        $this->assertSame('التصميم', $category->name_ar);

        $trainer = Trainer::factory()->create();

        $this->post(route('admin.courses.store'), [
            'name' => 'UI Basics',
            'name_ar' => 'أساسيات واجهات المستخدم',
            'price' => 500,
            'small_desc' => 'A short description.',
            'desc' => 'A longer description of the course.',
            'category_id' => $category->id,
            'trainer_id' => $trainer->id,
            'language' => 'en',
            'img' => UploadedFile::fake()->image('course.png', 600, 400),
        ])->assertSessionHasNoErrors();

        $course = Course::where('name', 'UI Basics')->firstOrFail();
        $this->assertSame('أساسيات واجهات المستخدم', $course->name_ar);

        $this->get(route('admin.courses.edit', $course->id))
            ->assertOk()
            ->assertSee('name="name_ar"', false)
            ->assertSee('أساسيات واجهات المستخدم');
    }
}
