<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Course;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class CourseManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_the_course_list_shows_every_course(): void
    {
        $this->signInAsAdmin();
        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);

        $response = $this->get(route('admin.courses.index'));

        $response->assertOk();
        $response->assertSee('Laravel From Scratch');

        // the row links to the course page, which needs the category id: the
        // list query has to select it, or building the URL throws
        $response->assertSee(route('front.show', [$course->category_id, $course->id]), false);
    }

    public function test_the_create_form_offers_the_categories_and_trainers(): void
    {
        $this->signInAsAdmin();
        Category::factory()->create(['name' => 'programming']);
        Trainer::factory()->create(['name' => 'Yahia Srour']);

        $response = $this->get(route('admin.courses.create'));

        $response->assertOk();
        $response->assertSee('programming');
        $response->assertSee('Yahia Srour');
    }

    public function test_an_admin_creates_a_course_with_a_photo(): void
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
            'language' => 'en',
            'img' => UploadedFile::fake()->image('course.png'),
        ]);

        $response->assertRedirect(route('admin.courses.index'));

        $course = Course::where('name', 'PHP Basics')->firstOrFail();
        $this->assertSame($category->id, $course->category_id);
        $this->assertSame($trainer->id, $course->trainer_id);
        $this->assertSame(1500, $course->price);
        // a name of its own, so a second upload in the same second cannot
        // land on this file
        $this->assertMatchesRegularExpression('/^\d{14}-[a-z0-9]{12}\.png$/', $course->img);
        $this->assertFileExists(public_path('uploads/Courses/'.$course->img));
    }

    public function test_a_course_the_academy_writes_is_on_the_site_at_once(): void
    {
        $this->signInAsAdmin();
        $category = Category::factory()->create(['name' => 'Programming']);
        $trainer = Trainer::factory()->create();

        $this->post(route('admin.courses.store'), [
            'name' => 'PHP Basics',
            'price' => '1500',
            'small_desc' => 'Start with PHP',
            'desc' => 'A longer description of the course.',
            'category_id' => $category->id,
            'trainer_id' => $trainer->id,
            'language' => 'en',
            'img' => UploadedFile::fake()->image('course.png'),
        ])->assertSessionHasNoErrors();

        $course = Course::where('name', 'PHP Basics')->firstOrFail();

        // the academy approves courses, so the form it writes itself does not
        // leave the course waiting in its own queue
        $this->assertNotNull($course->approved_at);
        $this->assertFalse($course->isPending());

        $this->get(route('front.courses.category', $category->id))
            ->assertOk()
            ->assertSee('PHP Basics');
    }

    public function test_a_course_needs_the_required_fields(): void
    {
        $this->signInAsAdmin();

        $response = $this->post(route('admin.courses.store'), []);

        $response->assertSessionHasErrors(['name', 'price', 'small_desc', 'desc', 'category_id', 'trainer_id', 'language', 'img']);
        $this->assertDatabaseCount('courses', 0);
    }

    public function test_a_course_has_to_point_at_a_real_category_and_trainer(): void
    {
        $this->signInAsAdmin();

        $response = $this->post(route('admin.courses.store'), [
            'name' => 'PHP Basics',
            'price' => '1500',
            'small_desc' => 'Start with PHP',
            'desc' => 'A longer description of the course.',
            'category_id' => 999,
            'trainer_id' => 999,
            'language' => 'en',
            'img' => UploadedFile::fake()->image('course.png'),
        ]);

        $response->assertSessionHasErrors(['category_id', 'trainer_id']);
        $this->assertDatabaseCount('courses', 0);
    }

    public function test_editing_a_course_without_a_new_photo_keeps_the_old_one(): void
    {
        $this->signInAsAdmin();
        $course = Course::factory()->create(['name' => 'Old title', 'img' => '11.png']);
        $other = Category::factory()->create();

        $response = $this->post(route('admin.courses.update'), [
            'id' => $course->id,
            'name' => 'New title',
            'price' => '2000',
            'small_desc' => 'Updated',
            'desc' => 'Updated description.',
            'category_id' => $other->id,
            'trainer_id' => $course->trainer_id,
            'language' => 'en',
        ]);

        $response->assertRedirect(route('admin.courses.index'));
        $this->assertDatabaseHas('courses', [
            'id' => $course->id,
            'name' => 'New title',
            'price' => '2000',
            'category_id' => $other->id,
            'img' => '11.png',
        ]);
    }

    public function test_an_admin_deletes_a_course(): void
    {
        $this->signInAsAdmin();
        $course = Course::factory()->create(['img' => 'nonexistent-photo.png']);

        $response = $this->from(route('admin.courses.index'))->post(route('admin.courses.delete', $course->id));

        $response->assertRedirect(route('admin.courses.index'));
        $this->assertDatabaseMissing('courses', ['id' => $course->id]);
    }

    public function test_the_edit_form_is_filled_with_the_course(): void
    {
        $this->signInAsAdmin();
        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);

        $response = $this->get(route('admin.courses.edit', $course->id));

        $response->assertOk();
        $response->assertSee('Laravel From Scratch');
    }

    public function test_the_edit_form_warns_when_capacity_is_below_enrolments_without_changing_the_enrolment(): void
    {
        $this->signInAsAdmin();
        $course = Course::factory()->create(['name' => 'Laravel From Scratch', 'capacity' => 2]);
        $students = Student::factory()->count(3)->create();
        foreach ($students as $student) {
            $student->courses()->attach($course->id, ['status' => 'approve']);
        }

        $response = $this->get(route('admin.courses.edit', $course->id));

        $response->assertOk();
        $response->assertSee('Warning: 3 students are currently enrolled.');
        $response->assertSee('Lowering capacity will not remove anyone');
        $response->assertSee('no new student can be approved until the enrolled count falls below the new capacity');
        $this->assertSame(3, $course->approvedStudentCount());
    }

    public function test_the_edit_form_shows_the_capacity_warning_in_arabic(): void
    {
        $this->signInAsAdmin();
        $course = Course::factory()->create(['name' => 'Laravel From Scratch', 'capacity' => 2]);
        $students = Student::factory()->count(3)->create();
        foreach ($students as $student) {
            $student->courses()->attach($course->id, ['status' => 'approve']);
        }

        $response = $this->withSession(['locale' => 'ar'])->get(route('admin.courses.edit', $course->id));

        $response->assertOk();
        $response->assertSee('تحذير: يوجد حاليًا 3 طلاب مسجّلون.');
        $response->assertSee('خفض السعة لن يزيل أي طالب');
        $response->assertSee('لن يمكن الموافقة على تسجيل طالب جديد حتى ينخفض عدد المسجلين عن السعة الجديدة');
        $this->assertSame(3, $course->approvedStudentCount());
    }

    public function test_a_price_that_is_not_a_whole_number_of_dollars_is_refused(): void
    {
        $this->signInAsAdmin();
        $category = Category::factory()->create();
        $trainer = Trainer::factory()->create();

        $attempts = [
            'abc' => 'The price has to be a whole number of dollars, with no cents.',
            '-500' => 'The price cannot be negative.',
            '12.50' => 'The price has to be a whole number of dollars, with no cents.',
            '1000001' => 'The price cannot be more than 1,000,000.',
        ];

        foreach ($attempts as $price => $message) {
            $response = $this->post(route('admin.courses.store'), [
                'name' => 'PHP Basics',
                'price' => (string) $price,
                'small_desc' => 'Start with PHP',
                'desc' => 'A longer description of the course.',
                'category_id' => $category->id,
                'trainer_id' => $trainer->id,
                'language' => 'en',
                'img' => UploadedFile::fake()->image('course.png'),
            ]);

            $response->assertSessionHasErrors(['price' => $message]);
        }

        $this->assertDatabaseCount('courses', 0);
    }

    public function test_the_fee_is_stored_as_a_number_and_printed_with_thousands(): void
    {
        $this->signInAsAdmin();
        $this->seedSiteWideContent();

        $course = Course::factory()->create(['name' => 'Laravel From Scratch', 'price' => 1500]);

        // The price a student pays is the trainer's price plus the academy's
        // share, and it is printed exactly, piasters and all.
        $this->get(route('admin.courses.index'))->assertSee('1,500.00 EGP');

        $this->get(route('front.show', [$course->category_id, $course->id]))->assertSee('1,500.00 EGP');
    }

    public function test_two_photos_uploaded_in_the_same_second_keep_separate_files(): void
    {
        $this->signInAsAdmin();
        $category = Category::factory()->create();
        $trainer = Trainer::factory()->create();

        $names = [];

        foreach (['First course', 'Second course'] as $name) {
            $this->post(route('admin.courses.store'), [
                'name' => $name,
                'price' => '1000',
                'small_desc' => 'Start with PHP',
                'desc' => 'A longer description of the course.',
                'category_id' => $category->id,
                'trainer_id' => $trainer->id,
                'language' => 'en',
                'img' => UploadedFile::fake()->image('course.png'),
            ])->assertSessionHasNoErrors();

            $names[] = Course::where('name', $name)->firstOrFail()->img;
        }

        $this->assertNotSame($names[0], $names[1], 'the second upload took the first one\'s name');
        $this->assertFileExists(public_path('uploads/Courses/'.$names[0]));
        $this->assertFileExists(public_path('uploads/Courses/'.$names[1]));
    }

    public function test_the_old_photo_stays_until_the_new_one_has_been_saved(): void
    {
        $this->signInAsAdmin();
        $course = Course::factory()->create(['name' => 'PHP Basics', 'img' => 'old-photo-'.uniqid().'.png']);

        File::ensureDirectoryExists(public_path('uploads/Courses'));
        File::put(public_path('uploads/Courses/'.$course->img), 'the old photo');

        // Nothing in the form makes the save fail, so the database is told to
        // refuse it. What is being checked is the order of the two steps: the
        // old photo must not go before the record has the new one.
        DB::statement("CREATE TRIGGER courses_update_fails BEFORE UPDATE ON courses BEGIN SELECT RAISE(ABORT, 'the save failed'); END");

        $filesBefore = count(File::files(public_path('uploads/Courses')));

        try {
            $this->withoutExceptionHandling()->post(route('admin.courses.update'), [
                'id' => $course->id,
                'name' => 'PHP Basics',
                'price' => '1500',
                'small_desc' => 'Start with PHP',
                'desc' => 'A longer description of the course.',
                'category_id' => $course->category_id,
                'trainer_id' => $course->trainer_id,
                'language' => 'en',
                'img' => UploadedFile::fake()->image('course.png'),
            ]);

            $this->fail('the update should have failed');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('the save failed', $exception->getMessage());
        }

        $this->assertFileExists(public_path('uploads/Courses/'.$course->img));
        $this->assertSame($course->img, $course->fresh()->img);

        // and the photo uploaded for the save that failed is not left behind
        $this->assertSame($filesBefore, count(File::files(public_path('uploads/Courses'))));
    }

    public function test_a_course_with_enrolments_is_not_deleted(): void
    {
        $this->signInAsAdmin();
        $course = Course::factory()->create(['name' => 'PHP Basics']);
        $student = Student::factory()->create();
        $student->courses()->attach($course->id, ['status' => 'pending']);

        $response = $this->followingRedirects()
            ->from(route('admin.courses.index'))
            ->post(route('admin.courses.delete', $course->id));

        $response->assertOk();
        $response->assertSee('PHP Basics has 1 student enrolled or waiting for an answer, so the course cannot be deleted.');
        $response->assertSee('Archive it instead');
        $response->assertDontSee('SQLSTATE');
        $this->assertDatabaseHas('courses', ['id' => $course->id]);
        $this->assertDatabaseHas('course_student', ['course_id' => $course->id]);
    }
}
