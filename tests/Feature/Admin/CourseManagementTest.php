<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Course;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class CourseManagementTest extends TestCase
{
    use RefreshDatabase;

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
            'img' => UploadedFile::fake()->image('course.png'),
        ]);

        $response->assertRedirect(route('admin.courses.index'));

        $course = Course::where('name', 'PHP Basics')->firstOrFail();
        $this->assertSame($category->id, $course->category_id);
        $this->assertSame($trainer->id, $course->trainer_id);
        $this->assertSame(1500, $course->price);
        $this->assertMatchesRegularExpression('/^\d+\.png$/', $course->img);
        $this->assertFileExists(public_path('uploads/Courses/'.$course->img));
    }

    public function test_a_course_needs_the_required_fields(): void
    {
        $this->signInAsAdmin();

        $response = $this->post(route('admin.courses.store'), []);

        $response->assertSessionHasErrors(['name', 'price', 'small_desc', 'desc', 'category_id', 'trainer_id', 'img']);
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
}
