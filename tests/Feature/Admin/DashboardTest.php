<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Course;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_dashboard_shows_the_real_counts(): void
    {
        $this->signInAsAdmin();

        $category = Category::factory()->create();
        $trainers = Trainer::factory()->count(2)->create();
        $students = Student::factory()->count(4)->create();

        $courses = collect();

        for ($i = 0; $i < 3; $i++) {
            $courses->push(Course::factory()->create([
                'category_id' => $category->id,
                'trainer_id' => $trainers[$i % 2]->id,
            ]));
        }

        $students[0]->courses()->attach($courses[0]->id, ['status' => 'pending']);
        $students[1]->courses()->attach($courses[1]->id, ['status' => 'pending']);
        $students[2]->courses()->attach($courses[2]->id, ['status' => 'approve']);

        $response = $this->get(route('admin.home'));

        $response->assertOk();
        $response->assertViewHas('students_count', 4);
        $response->assertViewHas('courses_count', 3);
        $response->assertViewHas('trainers_count', 2);
        $response->assertViewHas('categories_count', 1);
        $response->assertViewHas('pending_requests_count', 2);

        $response->assertSee('Students');
        $response->assertSee('Pending enrollment requests');
    }

    public function test_pending_requests_only_count_the_ones_waiting_for_an_answer(): void
    {
        $this->signInAsAdmin();

        $approved = Course::factory()->create();
        $rejected = Course::factory()->create();
        $student = Student::factory()->create();
        $student->courses()->attach($approved->id, ['status' => 'approve']);
        $student->courses()->attach($rejected->id, ['status' => 'reject']);

        $this->get(route('admin.home'))->assertViewHas('pending_requests_count', 0);
    }

    public function test_the_pending_card_links_to_the_students_waiting_for_an_answer(): void
    {
        $this->signInAsAdmin();

        $this->get(route('admin.home'))
            ->assertSee(route('admin.students.index', ['pending' => 1]));
    }

    public function test_the_pending_banner_says_what_approving_does(): void
    {
        $this->signInAsAdmin();

        $response = $this->get(route('admin.home'));

        $response->assertSee('records the decision and emails the student');
        $response->assertDontSee('gives the student the course straight away');
    }

    public function test_the_dashboard_needs_an_admin(): void
    {
        $this->get(route('admin.home'))->assertRedirect(route('admin.login'));
    }

    public function test_the_student_list_can_show_only_the_pending_requests(): void
    {
        $this->signInAsAdmin();

        $course = Course::factory()->create();
        $waiting = Student::factory()->create(['name' => 'Waiting Student']);
        $approved = Student::factory()->create(['name' => 'Approved Student']);

        $waiting->courses()->attach($course->id, ['status' => 'pending']);
        $approved->courses()->attach($course->id, ['status' => 'approve']);

        $response = $this->get(route('admin.students.index', ['pending' => 1]));

        $response->assertOk();
        $response->assertSee('Waiting Student');
        $response->assertDontSee('Approved Student');
        $response->assertSee('Show all students');
    }

    public function test_the_student_list_still_shows_everyone_without_the_filter(): void
    {
        $this->signInAsAdmin();

        Student::factory()->create(['name' => 'Waiting Student']);
        Student::factory()->create(['name' => 'Approved Student']);

        $response = $this->get(route('admin.students.index'));

        $response->assertOk();
        $response->assertSee('Waiting Student');
        $response->assertSee('Approved Student');
        $response->assertDontSee('Show all students');
    }

    public function test_the_dashboard_lists_the_latest_enrollment_requests(): void
    {
        $this->signInAsAdmin();

        $course = Course::factory()->create(['name' => 'Advanced Laravel']);
        $student = Student::factory()->create([
            'name' => 'Mona Adel',
            'email' => 'mona@example.test',
        ]);

        $student->courses()->attach($course->id, ['status' => 'pending']);

        $response = $this->get(route('admin.home'));

        $response->assertOk();
        $response->assertSee('Latest enrollment requests');
        $response->assertSee('Mona Adel');
        $response->assertSee('mona@example.test');
        $response->assertSee('Advanced Laravel');
        $response->assertSee('class="status status-pending"', false);
    }

    public function test_the_dashboard_shows_how_many_courses_each_category_has(): void
    {
        $this->signInAsAdmin();

        $programming = Category::factory()->create(['name' => 'Programming']);
        $design = Category::factory()->create(['name' => 'Design']);

        Course::factory()->count(2)->create(['category_id' => $programming->id]);
        Course::factory()->create(['category_id' => $design->id]);

        $response = $this->get(route('admin.home'));

        $response->assertOk();
        $response->assertSee('Courses by category');
        $response->assertViewHas('courses_by_category', function ($categories) {
            return $categories->firstWhere('name', 'Programming')->courses_count === 2
                && $categories->firstWhere('name', 'Design')->courses_count === 1;
        });
    }

    public function test_the_dashboard_lists_the_newest_students(): void
    {
        $this->signInAsAdmin();

        Student::factory()->create(['name' => 'Older Student']);
        $newest = Student::factory()->create(['name' => 'Newest Student']);

        $response = $this->get(route('admin.home'));

        $response->assertOk();
        $response->assertSee('Newest students');
        $response->assertSee('Newest Student');
        $response->assertViewHas('latest_students', function ($students) use ($newest) {
            return $students->first()->id === $newest->id;
        });
    }
}
