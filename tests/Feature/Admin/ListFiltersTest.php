<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Course;
use App\Models\Review;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The column filters on the management lists.
 *
 * Each list offers a fixed set of answers and keeps only those, so the tests
 * cover three things: a real answer narrows the list, an answer the page does
 * not offer changes nothing, and the filter lives beside the search, the tabs
 * and the scope the page already had instead of replacing them.
 */
class ListFiltersTest extends TestCase
{
    use RefreshDatabase;

    public function test_students_can_be_narrowed_by_status_and_by_speciality(): void
    {
        $this->signInAsAdmin();

        $active = Student::factory()->create(['name' => 'Active One', 'speciality' => 'Backend']);
        $archived = Student::factory()->create(['name' => 'Archived One', 'speciality' => 'Backend', 'archived_at' => now()]);
        Student::factory()->create(['name' => 'Designer One', 'speciality' => 'Design']);

        $this->get(route('admin.students.index', ['status' => 'archived']))
            ->assertOk()
            ->assertViewHas('students', fn ($rows) => $rows->modelKeys() === [$archived->id]);

        $this->get(route('admin.students.index', ['speciality' => 'Backend']))
            ->assertOk()
            ->assertViewHas('students', fn ($rows) => $rows->modelKeys() === [$archived->id, $active->id]);
    }

    public function test_a_student_filter_the_page_does_not_offer_is_ignored(): void
    {
        $this->signInAsAdmin();

        Student::factory()->count(3)->create();

        $this->get(route('admin.students.index', ['status' => 'deleted', 'speciality' => 'No Such Speciality']))
            ->assertOk()
            ->assertViewHas('students', fn ($rows) => $rows->count() === 3)
            ->assertSee('All statuses');
    }

    public function test_a_student_filter_and_the_search_narrow_the_same_list(): void
    {
        $this->signInAsAdmin();

        $match = Student::factory()->create(['name' => 'Nour Adel', 'speciality' => 'Backend']);
        $otherSpeciality = Student::factory()->create(['name' => 'Nour Hassan', 'speciality' => 'Design']);
        Student::factory()->create(['name' => 'Someone Else', 'speciality' => 'Backend']);

        $this->get(route('admin.students.index', ['q' => 'Nour', 'speciality' => 'Backend']))
            ->assertOk()
            ->assertViewHas('students', fn ($rows) => $rows->modelKeys() === [$match->id])
            ->assertViewHas('scopeCount', 2);

        $this->assertNotSame($match->id, $otherSpeciality->id);
    }

    public function test_the_clear_button_appears_only_once_something_narrows_the_list(): void
    {
        $this->signInAsAdmin();
        Student::factory()->create(['speciality' => 'Backend']);

        // Nothing chosen: the bar is untouched, so there is nothing to clear.
        $this->get(route('admin.students.index'))
            ->assertOk()
            ->assertSee('data-list-clear hidden', false);

        // A filter alone is enough to offer Clear, without any search term.
        $this->get(route('admin.students.index', ['speciality' => 'Backend']))
            ->assertOk()
            ->assertDontSee('data-list-clear hidden', false)
            ->assertSee('Clear');
    }

    public function test_courses_can_be_narrowed_by_category_language_and_status(): void
    {
        $this->signInAsAdmin();

        $backend = Category::factory()->create(['name' => 'Backend']);
        $design = Category::factory()->create(['name' => 'Design']);

        $laravel = Course::factory()->create(['name' => 'Laravel', 'category_id' => $backend->id, 'language' => 'en']);
        $arabic = Course::factory()->create(['name' => 'Laravel AR', 'category_id' => $backend->id, 'language' => 'ar']);
        Course::factory()->create(['name' => 'Figma', 'category_id' => $design->id, 'language' => 'en']);
        $archived = Course::factory()->create(['name' => 'Old PHP', 'category_id' => $backend->id, 'language' => 'en', 'archived_at' => now()]);

        $this->get(route('admin.courses.index', ['category' => $backend->id]))
            ->assertOk()
            ->assertViewHas('courses', fn ($rows) => $rows->modelKeys() === [$archived->id, $arabic->id, $laravel->id]);

        $this->get(route('admin.courses.index', ['language' => 'ar']))
            ->assertOk()
            ->assertViewHas('courses', fn ($rows) => $rows->modelKeys() === [$arabic->id]);

        $this->get(route('admin.courses.index', ['status' => 'archived']))
            ->assertOk()
            ->assertViewHas('courses', fn ($rows) => $rows->modelKeys() === [$archived->id]);

        // All three together, which is what the bar is for.
        $this->get(route('admin.courses.index', ['category' => $backend->id, 'language' => 'en', 'status' => 'active']))
            ->assertOk()
            ->assertViewHas('courses', fn ($rows) => $rows->modelKeys() === [$laravel->id]);
    }

    public function test_trainers_can_be_narrowed_by_speciality(): void
    {
        $this->signInAsAdmin();

        $backend = Trainer::factory()->create(['name' => 'Backend Coach', 'speciality' => 'Backend']);
        Trainer::factory()->create(['name' => 'Design Coach', 'speciality' => 'Design']);

        $this->get(route('admin.trainers.index', ['speciality' => 'Backend']))
            ->assertOk()
            ->assertViewHas('trainers', fn ($rows) => $rows->modelKeys() === [$backend->id]);
    }

    public function test_categories_can_be_narrowed_by_whether_they_hold_courses(): void
    {
        $this->signInAsAdmin();

        $used = Category::factory()->create(['name' => 'Backend']);
        $empty = Category::factory()->create(['name' => 'Empty One']);
        Course::factory()->create(['category_id' => $used->id]);

        $this->get(route('admin.cats.index', ['courses' => 'with']))
            ->assertOk()
            ->assertViewHas('cats', fn ($rows) => $rows->modelKeys() === [$used->id]);

        $this->get(route('admin.cats.index', ['courses' => 'without']))
            ->assertOk()
            ->assertViewHas('cats', fn ($rows) => $rows->modelKeys() === [$empty->id]);
    }

    public function test_requests_can_be_narrowed_by_course_and_the_tabs_keep_the_filter(): void
    {
        $this->signInAsAdmin();

        $first = Course::factory()->create(['name' => 'Laravel Basics']);
        $second = Course::factory()->create(['name' => 'Advanced PHP']);
        $student = Student::factory()->create(['name' => 'First Student']);
        $other = Student::factory()->create(['name' => 'Second Student']);
        $student->courses()->attach($first->id, ['status' => 'pending']);
        $other->courses()->attach($second->id, ['status' => 'pending']);

        $this->get(route('admin.requests.index', ['status' => 'all', 'course' => $first->id]))
            ->assertOk()
            ->assertViewHas('requests', fn ($page) => $page->pluck('course_id')->all() === [$first->id])
            // A tab switch carries the filter instead of dropping it.
            ->assertSee('course='.$first->id, false);
    }

    public function test_reviews_can_be_narrowed_by_rating_and_by_course(): void
    {
        $this->signInAsAdmin();

        $five = Review::factory()->create(['rating' => 5, 'status' => Review::PUBLISHED]);
        $three = Review::factory()->create(['rating' => 3, 'status' => Review::PUBLISHED]);

        $this->get(route('admin.reviews.index', ['status' => 'all', 'rating' => '5']))
            ->assertOk()
            ->assertViewHas('reviews', fn ($page) => $page->pluck('id')->all() === [$five->id]);

        $this->get(route('admin.reviews.index', ['status' => 'all', 'course' => $three->course_id]))
            ->assertOk()
            ->assertViewHas('reviews', fn ($page) => $page->pluck('course_id')->unique()->all() === [$three->course_id]);
    }

    public function test_one_students_courses_can_be_narrowed_by_the_state_of_each_request(): void
    {
        $this->signInAsAdmin();

        $student = Student::factory()->create();
        $approved = Course::factory()->create(['name' => 'Approved Course']);
        $pending = Course::factory()->create(['name' => 'Pending Course']);
        $student->courses()->attach($approved->id, ['status' => 'approve']);
        $student->courses()->attach($pending->id, ['status' => 'pending']);

        $this->get(route('admin.students.showCourses', $student->id))
            ->assertOk()
            ->assertSee('Approved Course')
            ->assertSee('Pending Course');

        $this->get(route('admin.students.showCourses', ['id' => $student->id, 'status' => 'approve']))
            ->assertOk()
            ->assertViewHas('courses', fn ($courses) => $courses->pluck('id')->all() === [$approved->id]);
    }
}
