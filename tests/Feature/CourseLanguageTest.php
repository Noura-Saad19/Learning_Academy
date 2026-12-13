<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Course;
use App\Models\Trainer;
use Database\Seeders\CategorySeeder;
use Database\Seeders\CourseSeeder;
use Database\Seeders\TrainerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * A course is taught in one language: its title and description are written in
 * that language, and an Arabic course is its own course rather than a second
 * set of columns. The site around it stays bilingual.
 */
class CourseLanguageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_the_courses_table_carries_a_language_and_gives_a_row_written_without_one_the_default(): void
    {
        $this->assertTrue(Schema::hasColumn('courses', 'language'));

        $category = Category::factory()->create();
        $trainer = Trainer::factory()->create();

        // the courses that were in the table before the column existed, and any
        // row written without it, read as English rather than as null
        DB::table('courses')->insert([
            'category_id' => $category->id,
            'trainer_id' => $trainer->id,
            'name' => 'A course from before the column',
            'small_desc' => 'Written without a language',
            'desc' => 'A longer description of the course.',
            'price' => 1000,
            'img' => '11.png',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertSame('en', DB::table('courses')->where('name', 'A course from before the column')->value('language'));
        $this->assertSame('en', Course::factory()->create()->fresh()->language);
    }

    public function test_the_language_list_is_english_and_arabic(): void
    {
        $this->assertSame(['en' => 'English', 'ar' => 'Arabic'], Course::LANGUAGES);
    }

    public function test_the_create_form_offers_both_languages(): void
    {
        $this->signInAsAdmin();
        Category::factory()->create();
        Trainer::factory()->create();

        $response = $this->get(route('admin.courses.create'));

        $response->assertOk();
        $response->assertSee('name="language"', false);
        $response->assertSee('Choose a language');
        $response->assertSee('English');
        $response->assertSee('Arabic');
    }

    public function test_an_admin_creates_an_arabic_course(): void
    {
        $this->signInAsAdmin();
        $category = Category::factory()->create();
        $trainer = Trainer::factory()->create();

        $response = $this->post(route('admin.courses.store'), [
            'name' => 'أساسيات لارافيل',
            'price' => '1500',
            'small_desc' => 'ابدأ مع لارافيل',
            'desc' => 'وصف أطول للكورس.',
            'category_id' => $category->id,
            'trainer_id' => $trainer->id,
            'language' => 'ar',
            'img' => UploadedFile::fake()->image('course.png'),
        ]);

        $response->assertRedirect(route('admin.courses.index'));
        $this->assertSame('ar', Course::where('name', 'أساسيات لارافيل')->firstOrFail()->language);
    }

    public function test_an_admin_changes_the_language_of_a_course(): void
    {
        $this->signInAsAdmin();
        $course = Course::factory()->create(['language' => 'en']);

        $response = $this->post(route('admin.courses.update'), [
            'id' => $course->id,
            'name' => $course->name,
            'price' => (string) $course->price,
            'small_desc' => $course->small_desc,
            'desc' => $course->desc,
            'category_id' => $course->category_id,
            'trainer_id' => $course->trainer_id,
            'language' => 'ar',
        ]);

        $response->assertRedirect(route('admin.courses.index'));
        $this->assertSame('ar', $course->fresh()->language);
    }

    public function test_a_course_needs_a_language(): void
    {
        $this->signInAsAdmin();
        $category = Category::factory()->create();
        $trainer = Trainer::factory()->create();

        $response = $this->post(route('admin.courses.store'), [
            'name' => 'PHP Basics',
            'price' => '1500',
            'small_desc' => 'Start with PHP',
            'desc' => 'A longer description of the course.',
            'category_id' => $category->id,
            'trainer_id' => $trainer->id,
            'img' => UploadedFile::fake()->image('course.png'),
        ]);

        $response->assertSessionHasErrorsIn('admin', 'language');
        $this->assertDatabaseCount('courses', 0);
    }

    public function test_a_language_the_site_does_not_teach_is_refused(): void
    {
        $this->signInAsAdmin();
        $category = Category::factory()->create();
        $trainer = Trainer::factory()->create();

        $response = $this->post(route('admin.courses.store'), [
            'name' => 'PHP Basics',
            'price' => '1500',
            'small_desc' => 'Start with PHP',
            'desc' => 'A longer description of the course.',
            'category_id' => $category->id,
            'trainer_id' => $trainer->id,
            'language' => 'fr',
            'img' => UploadedFile::fake()->image('course.png'),
        ]);

        $response->assertSessionHasErrorsIn('admin', 'language');
        $this->assertDatabaseCount('courses', 0);
    }

    public function test_the_course_list_shows_the_language_of_each_course(): void
    {
        $this->signInAsAdmin();
        Course::factory()->create(['name' => 'Arabic course', 'language' => 'ar']);
        Course::factory()->create(['name' => 'English course', 'language' => 'en']);

        $response = $this->get(route('admin.courses.index'));

        $response->assertOk();
        $response->assertSeeInOrder(['English course', 'English', 'Arabic course', 'Arabic']);
    }

    public function test_the_catalog_offers_the_language_filter(): void
    {
        $category = Category::factory()->create();

        $response = $this->get(route('front.courses.category', $category->id));

        $response->assertOk();
        $response->assertSee('name="language"', false);
        $response->assertSee('All languages');
    }

    public function test_the_catalog_filters_by_language(): void
    {
        $category = Category::factory()->create();
        $this->courseIn($category, 'Laravel From Scratch', 'en');
        $this->courseIn($category, 'أساسيات لارافيل', 'ar');

        $response = $this->get(route('front.courses.category', ['id' => $category->id, 'language' => 'ar']));

        $response->assertOk();
        $response->assertSee('أساسيات لارافيل');
        $response->assertDontSee('Laravel From Scratch');
    }

    public function test_the_language_filter_works_with_the_name_search(): void
    {
        $category = Category::factory()->create();
        $this->courseIn($category, 'Laravel Basics', 'en');
        $this->courseIn($category, 'Laravel Advanced', 'ar');

        $response = $this->get(route('front.courses.category', [
            'id' => $category->id,
            'q' => 'laravel',
            'language' => 'en',
        ]));

        $response->assertOk();
        $response->assertSee('Laravel Basics');
        $response->assertDontSee('Laravel Advanced');
    }

    public function test_the_language_filter_survives_choosing_another_category(): void
    {
        $programming = Category::factory()->create();
        $design = Category::factory()->create();

        $response = $this->get(route('front.courses.category', [
            'id' => $programming->id,
            'category_id' => $design->id,
            'language' => 'ar',
        ]));

        $response->assertRedirect(route('front.courses.category', ['id' => $design->id, 'language' => 'ar']));
    }

    public function test_a_language_the_site_does_not_teach_is_not_a_filter(): void
    {
        $category = Category::factory()->create();

        $response = $this->get(route('front.courses.category', ['id' => $category->id, 'language' => 'fr']));

        // The catalog's filter is the public area's form, not the admin's.
        $response->assertRedirect();
        $response->assertSessionHasErrorsIn('front', 'language');
    }

    public function test_the_course_page_says_which_language_the_course_is_taught_in(): void
    {
        $course = Course::factory()->create(['name' => 'أساسيات لارافيل', 'language' => 'ar']);

        $response = $this->get(route('front.show', [$course->category_id, $course->id]));

        $response->assertOk();
        $response->assertSee('Taught in');
        $response->assertSee('Arabic');
    }

    public function test_a_course_page_says_english_for_a_course_that_carries_no_language_of_its_own(): void
    {
        $course = Course::factory()->create(['name' => 'PHP Basics']);

        $response = $this->get(route('front.show', [$course->category_id, $course->id]));

        $response->assertOk();
        $response->assertSee('Taught in');
        $response->assertSee('English');
    }

    public function test_the_seeded_courses_carry_a_language(): void
    {
        $this->seed(CategorySeeder::class);
        $this->seed(TrainerSeeder::class);
        $this->seed(CourseSeeder::class);

        $this->assertSame(18, Course::count());
        $this->assertSame(0, Course::whereNull('language')->count());
        $this->assertSame(18, Course::where('language', 'en')->count());
    }

    private function courseIn(Category $category, string $name, string $language): Course
    {
        return Course::factory()->create([
            'category_id' => $category->id,
            'trainer_id' => Trainer::factory()->create()->id,
            'name' => $name,
            'language' => $language,
        ]);
    }
}
