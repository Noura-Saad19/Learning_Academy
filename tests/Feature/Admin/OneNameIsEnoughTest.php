<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Course;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * One name is enough, in either language.
 *
 * A course or a category is named in English, in Arabic, or in both. When only
 * the Arabic name is written it fills the plain name, so the things built from
 * that column keep working: the slug behind a download, the sort, the search,
 * and every page that prints the name.
 */
class OneNameIsEnoughTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'either-language-472';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_a_course_written_in_arabic_alone_is_named_on_every_page(): void
    {
        $this->signInAsAdmin();

        $trainer = Trainer::factory()->create();
        $category = Category::factory()->create(['name' => 'Programming', 'name_ar' => 'البرمجة']);

        // no name key at all: the Arabic name is the whole name
        $this->post(route('admin.courses.store'), [
            'name_ar' => 'دورة لارافيل للمبتدئين',
            'price' => 500,
            'small_desc' => 'A short description.',
            'desc' => 'A longer description of the course.',
            'category_id' => $category->id,
            'trainer_id' => $trainer->id,
            'language' => 'ar',
            'img' => UploadedFile::fake()->image('course.png', 600, 400),
        ])->assertSessionHasNoErrors();

        $course = Course::where('name_ar', 'دورة لارافيل للمبتدئين')->firstOrFail();

        // the plain name is the Arabic one, so nothing downstream reads an empty name
        $this->assertSame('دورة لارافيل للمبتدئين', $course->name);
        $this->assertSame('دورة لارافيل للمبتدئين', $course->name_ar);

        // and it is the name on the Arabic pages and on the English ones
        $this->get(route('language.switch', 'ar'))->assertRedirect();
        $this->get(route('front.courses.category', $category->id))
            ->assertOk()
            ->assertSee('دورة لارافيل للمبتدئين');

        $this->get(route('language.switch', 'en'))->assertRedirect();
        $this->get(route('front.courses.category', $category->id))
            ->assertOk()
            ->assertSee('دورة لارافيل للمبتدئين');
    }

    public function test_a_category_written_in_arabic_alone_is_named_on_every_page(): void
    {
        $this->signInAsAdmin();

        $this->post(route('admin.cats.store'), ['name_ar' => 'تصميم الجرافيك'])
            ->assertRedirect(route('admin.cats.index'))
            ->assertSessionHasNoErrors();

        $category = Category::where('name_ar', 'تصميم الجرافيك')->firstOrFail();
        $this->assertSame('تصميم الجرافيك', $category->name);

        $course = Course::factory()->create(['name' => 'Poster Design', 'name_ar' => null, 'category_id' => $category->id]);

        $this->get(route('language.switch', 'en'))->assertRedirect();
        $this->get(route('front.courses.category', $category->id))
            ->assertOk()
            ->assertSee('تصميم الجرافيك')
            ->assertSee('Poster Design');
    }

    public function test_a_name_in_neither_language_is_refused_by_both_forms(): void
    {
        $this->signInAsAdmin();

        $this->post(route('admin.cats.store'), ['name' => '', 'name_ar' => '   '])
            ->assertSessionHasErrors('name');

        $this->assertSame(0, Category::count());

        $this->post(route('admin.courses.store'), [
            'name' => '',
            'name_ar' => '',
            'price' => 500,
            'small_desc' => 'A short description.',
            'desc' => 'A longer description of the course.',
            'category_id' => Category::factory()->create()->id,
            'trainer_id' => Trainer::factory()->create()->id,
            'language' => 'en',
            'img' => UploadedFile::fake()->image('course.png', 600, 400),
        ])->assertSessionHasErrors('name');

        $this->assertSame(0, Course::count());

        // the sentence a person reads, in the reader's own language
        $this->get(route('language.switch', 'ar'))->assertRedirect();
        $this->post(route('admin.cats.store'), ['name' => '', 'name_ar' => ''])
            ->assertSessionHasErrors(['name' => 'اكتب الاسم بالعربية أو بالإنجليزية، ويكفي أحدهما.']);
    }

    public function test_a_trainer_can_write_a_course_in_arabic_alone(): void
    {
        $trainer = $this->trainer();
        $this->signIn($trainer);

        $category = Category::factory()->create(['name' => 'Programming']);

        $this->post(route('trainer.courses.store'), [
            'name_ar' => 'أساسيات البرمجة',
            'small_desc' => 'A first course.',
            'desc' => 'Routing, controllers and a small project.',
            'category_id' => $category->id,
            'language' => 'ar',
        ])->assertSessionHasNoErrors();

        $course = Course::where('name_ar', 'أساسيات البرمجة')->firstOrFail();
        $this->assertSame('أساسيات البرمجة', $course->name);
        $this->assertSame($trainer->id, $course->trainer_id);

        // a trainer who writes neither name is told, and nothing is created
        $this->post(route('trainer.courses.store'), [
            'name' => '',
            'name_ar' => '',
            'small_desc' => 'A first course.',
            'desc' => 'Routing, controllers and a small project.',
            'category_id' => $category->id,
            'language' => 'ar',
        ])->assertSessionHasErrors('name');

        $this->assertSame(1, Course::count());
    }

    public function test_the_plain_name_is_filled_wherever_the_record_is_written_not_only_on_the_form(): void
    {
        $course = Course::factory()->create(['name' => '', 'name_ar' => 'دورة من سطر الأوامر']);
        $this->assertSame('دورة من سطر الأوامر', $course->fresh()->name);

        $category = Category::create(['name' => '', 'name_ar' => 'تصنيف من سطر الأوامر']);
        $this->assertSame('تصنيف من سطر الأوامر', $category->fresh()->name);

        // and a course with no name at all cannot be written by any path
        $this->expectException(ValidationException::class);
        Course::create(['name' => '', 'name_ar' => '  ', 'small_desc' => 'x', 'desc' => 'y', 'price' => 1]);
    }

    public function test_a_save_that_touches_neither_name_leaves_the_names_alone(): void
    {
        $course = Course::factory()->create(['name' => 'Laravel Basics', 'name_ar' => 'أساسيات لارافيل']);

        // a model read with a narrow select must not blank the Arabic name
        $narrow = Course::select('id', 'name', 'price')->findOrFail($course->id);
        $narrow->price = 700;
        $narrow->save();

        $this->assertSame('أساسيات لارافيل', $course->fresh()->name_ar);
        $this->assertSame('Laravel Basics', $course->fresh()->name);
    }

    public function test_the_admin_list_and_its_selects_find_a_course_by_its_arabic_name(): void
    {
        $this->signInAsAdmin();

        $category = Category::factory()->create(['name' => 'Programming', 'name_ar' => 'البرمجة']);
        $course = Course::factory()->create([
            'name' => 'Laravel From Scratch',
            'name_ar' => 'لارافيل من الصفر',
            'category_id' => $category->id,
        ]);

        $this->get(route('admin.courses.index', ['q' => 'لارافيل']))
            ->assertOk()
            ->assertSee('Laravel From Scratch')
            ->assertSee('لارافيل من الصفر');

        // the searchable selects answer to the Arabic name too, now that the
        // select branch and the Arabic name column are on the same branch
        $this->get(route('admin.search.courses', ['q' => 'لارافيل']))
            ->assertOk()
            ->assertJsonFragment(['value' => (string) $course->id, 'label' => 'Laravel From Scratch']);

        $this->get(route('admin.search.categories', ['q' => 'البرمجة']))
            ->assertOk()
            ->assertJsonFragment(['value' => (string) $category->id]);

        // the English name still finds them
        $this->get(route('admin.search.courses', ['q' => 'Laravel']))
            ->assertOk()
            ->assertJsonFragment(['value' => (string) $course->id]);

        $this->get(route('admin.courses.index', ['q' => 'Laravel']))
            ->assertOk()
            ->assertSee('Laravel From Scratch');
    }

    public function test_the_public_catalogue_finds_a_course_by_its_arabic_name(): void
    {
        $category = Category::factory()->create(['name' => 'Programming', 'name_ar' => 'البرمجة']);
        Course::factory()->create([
            'name' => 'Laravel From Scratch',
            'name_ar' => 'لارافيل من الصفر',
            'category_id' => $category->id,
        ]);
        Course::factory()->create(['name' => 'Something Else', 'name_ar' => null, 'category_id' => $category->id]);

        $this->get(route('language.switch', 'ar'))->assertRedirect();

        $this->get(route('front.courses.category', ['id' => $category->id, 'q' => 'لارافيل']))
            ->assertOk()
            ->assertSee('لارافيل من الصفر')
            ->assertDontSee('Something Else');
    }

    public function test_a_roster_file_keeps_a_name_when_the_course_is_named_in_arabic(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create(['name' => '', 'name_ar' => 'دورة عربية']);
        $this->signIn($trainer);

        $response = $this->get(route('trainer.courses.export', $course->id));

        $response->assertOk();

        // the file name is built from the plain name, which the Arabic name
        // filled, so the download is never "roster--2026-12-14.csv"
        $disposition = $response->headers->get('content-disposition');
        $this->assertMatchesRegularExpression('/filename=roster-[a-z0-9-]+-\d{4}-\d{2}-\d{2}\.csv/', $disposition);
        $this->assertStringNotContainsString('roster--', $disposition);
    }

    private function trainer(): Trainer
    {
        $trainer = Trainer::factory()->create();
        $trainer->email = 'trainer'.$trainer->id.'@example.test';
        $trainer->password = Hash::make(self::PASSWORD);
        $trainer->save();

        return $trainer;
    }

    private function signIn(Trainer $trainer): void
    {
        Auth::forgetGuards();
        $this->post('/trainer/login', ['email' => $trainer->email, 'password' => self::PASSWORD])->assertRedirect('/trainer');
    }
}
