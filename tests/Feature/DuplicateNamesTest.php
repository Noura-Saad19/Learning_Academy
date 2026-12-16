<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Course;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * One name, one row.
 *
 * Two categories with one name are one category the catalogue shows twice, and
 * two courses with one name under one trainer are one course whose requests,
 * money and reviews are split between two rows. A course name is checked within
 * its trainer, not across the academy: two trainers may each teach "English A1".
 */
class DuplicateNamesTest extends TestCase
{
    use RefreshDatabase;

    private const TRAINER_PASSWORD = 'workspace-pass-472';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    private function adminCoursePayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Laravel From Scratch',
            'price' => 500,
            'small_desc' => 'A first course in Laravel.',
            'desc' => 'Routing, controllers, views and a small project.',
            'language' => 'en',
            'img' => UploadedFile::fake()->image('course.png', 600, 400),
        ], $overrides);
    }

    public function test_two_categories_cannot_carry_one_name(): void
    {
        $this->signInAsAdmin();

        $this->post(route('admin.cats.store'), ['name' => 'Programming'])
            ->assertRedirect(route('admin.cats.index'))
            ->assertSessionHasNoErrors();

        $this->from(route('admin.cats.index'))
            ->post(route('admin.cats.store'), ['name' => '  programming '])
            ->assertSessionHasErrors('name');

        $this->assertSame(1, Category::count());
        $this->assertStringContainsString(
            __('admin.cats.name_taken'),
            session('errors')->first('name')
        );
    }

    public function test_a_category_named_in_arabic_cannot_repeat_an_english_one(): void
    {
        $this->signInAsAdmin();

        $this->post(route('admin.cats.store'), ['name' => 'Programming'])->assertSessionHasNoErrors();

        // The sentence lands on the field that was actually filled in.
        $this->from(route('admin.cats.index'))
            ->post(route('admin.cats.store'), ['name_ar' => 'Programming'])
            ->assertSessionHasErrors('name_ar');

        $this->assertSame(1, Category::count());
    }

    public function test_a_category_may_keep_its_own_name_when_it_is_edited(): void
    {
        $category = Category::factory()->create(['name' => 'Programming']);
        $this->signInAsAdmin();

        $this->post(route('admin.cats.update'), [
            'id' => $category->id,
            'name' => 'Programming',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Programming', $category->fresh()->name);
    }

    public function test_a_trainer_cannot_write_the_same_course_twice(): void
    {
        $this->signInAsAdmin();
        $category = Category::factory()->create(['name' => 'Programming']);
        $trainer = Trainer::factory()->create();

        $this->post(route('admin.courses.store'), $this->adminCoursePayload([
            'category_id' => $category->id,
            'trainer_id' => $trainer->id,
        ]))->assertSessionHasNoErrors();

        $this->from(route('admin.courses.create'))
            ->post(route('admin.courses.store'), $this->adminCoursePayload([
                'category_id' => $category->id,
                'trainer_id' => $trainer->id,
            ]))
            ->assertSessionHasErrors('name');

        $this->assertSame(1, Course::count());
        $this->assertStringContainsString(
            __('admin.courses.name_taken'),
            session('errors')->first('name')
        );
    }

    public function test_two_trainers_may_each_teach_a_course_of_the_same_name(): void
    {
        $this->signInAsAdmin();
        $category = Category::factory()->create(['name' => 'Languages']);
        $first = Trainer::factory()->create();
        $second = Trainer::factory()->create();

        $this->post(route('admin.courses.store'), $this->adminCoursePayload([
            'name' => 'English A1',
            'category_id' => $category->id,
            'trainer_id' => $first->id,
        ]))->assertSessionHasNoErrors();

        $this->post(route('admin.courses.store'), $this->adminCoursePayload([
            'name' => 'English A1',
            'category_id' => $category->id,
            'trainer_id' => $second->id,
        ]))->assertSessionHasNoErrors();

        $this->assertSame(2, Course::count());
    }

    public function test_a_course_may_keep_its_own_name_when_it_is_edited(): void
    {
        $this->signInAsAdmin();
        $category = Category::factory()->create(['name' => 'Programming']);
        $trainer = Trainer::factory()->create();
        $course = Course::factory()->create([
            'name' => 'Laravel From Scratch',
            'category_id' => $category->id,
            'trainer_id' => $trainer->id,
        ]);

        $this->post(route('admin.courses.update'), $this->adminCoursePayload([
            'id' => $course->id,
            'category_id' => $category->id,
            'trainer_id' => $trainer->id,
            'img' => null,
        ]))->assertSessionHasNoErrors();

        $this->assertSame('Laravel From Scratch', $course->fresh()->name);
    }

    public function test_the_trainers_own_form_refuses_a_second_course_of_the_same_name(): void
    {
        $category = Category::factory()->create(['name' => 'Programming']);
        $trainer = Trainer::factory()->create();
        $trainer->email = 'hala.mansour@example.test';
        $trainer->password = Hash::make(self::TRAINER_PASSWORD);
        $trainer->save();

        $this->post('/trainer/login', ['email' => $trainer->email, 'password' => self::TRAINER_PASSWORD])
            ->assertRedirect('/trainer');

        $payload = [
            'name' => 'Laravel For Beginners',
            'small_desc' => 'A first course in Laravel.',
            'desc' => 'Routing, controllers and views.',
            'category_id' => $category->id,
            'language' => 'en',
        ];

        $this->post(route('trainer.courses.store'), $payload)->assertSessionHasNoErrors();

        $this->from(route('trainer.courses.create'))
            ->post(route('trainer.courses.store'), $payload)
            ->assertSessionHasErrors('name');

        $this->assertSame(1, Course::count());
    }
}
