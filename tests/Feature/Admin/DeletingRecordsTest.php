<?php

namespace Tests\Feature\Admin;

use App\Models\Course;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A plain delete stays available only for a record that is still empty. One
 * that has history behind it is refused, with the number in the way, instead of
 * letting the foreign key throw a database error onto the page.
 */
class DeletingRecordsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_course_with_enrolments_cannot_be_deleted(): void
    {
        $this->signInAsAdmin();

        $course = Course::factory()->create(['name' => 'Laravel From Scratch', 'img' => 'nonexistent-photo.png']);
        $student = Student::factory()->create();
        $student->courses()->attach($course->id, ['status' => 'pending']);

        $response = $this->from(route('admin.courses.index'))
            ->post(route('admin.courses.delete', $course->id));

        $response->assertRedirect(route('admin.courses.index'));
        $response->assertSessionHas('error', function ($message) {
            return str_contains($message, '1 student') && str_contains($message, 'Archive it instead');
        });

        $this->assertDatabaseHas('courses', ['id' => $course->id]);
        $this->assertDatabaseHas('course_student', ['course_id' => $course->id]);
    }

    public function test_a_course_with_two_enrolments_says_how_many_are_in_the_way(): void
    {
        $this->signInAsAdmin();

        $course = Course::factory()->create(['img' => 'nonexistent-photo.png']);
        $first = Student::factory()->create();
        $second = Student::factory()->create();
        $first->courses()->attach($course->id, ['status' => 'pending']);
        $second->courses()->attach($course->id, ['status' => 'approve']);

        $this->from(route('admin.courses.index'))
            ->post(route('admin.courses.delete', $course->id))
            ->assertSessionHas('error', function ($message) {
                return str_contains($message, '2 students');
            });

        $this->assertDatabaseHas('courses', ['id' => $course->id]);
    }

    public function test_a_student_with_requests_cannot_be_deleted(): void
    {
        $this->signInAsAdmin();

        $student = Student::factory()->create(['name' => 'Mona Fathy']);
        $course = Course::factory()->create();
        $student->courses()->attach($course->id, ['status' => 'approve']);

        $response = $this->from(route('admin.students.index'))
            ->post(route('admin.students.delete', $student->id));

        $response->assertRedirect(route('admin.students.index'));
        $response->assertSessionHas('error', function ($message) {
            return str_contains($message, '1 course request') && str_contains($message, 'Archive the student instead');
        });

        $this->assertDatabaseHas('students', ['id' => $student->id]);
    }

    public function test_archiving_a_course_is_not_a_way_to_delete_it(): void
    {
        $this->signInAsAdmin();

        $course = Course::factory()->create(['img' => 'nonexistent-photo.png']);
        $student = Student::factory()->create();
        $student->courses()->attach($course->id, ['status' => 'approve']);
        $course->archive();

        $this->from(route('admin.courses.index'))
            ->post(route('admin.courses.delete', $course->id))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('courses', ['id' => $course->id]);
    }

    public function test_an_empty_course_can_still_be_deleted(): void
    {
        $this->signInAsAdmin();

        $course = Course::factory()->create(['img' => 'nonexistent-photo.png']);

        $this->from(route('admin.courses.index'))
            ->post(route('admin.courses.delete', $course->id))
            ->assertRedirect(route('admin.courses.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('courses', ['id' => $course->id]);
    }

    public function test_an_empty_student_can_still_be_deleted(): void
    {
        $this->signInAsAdmin();

        $student = Student::factory()->create();

        $this->from(route('admin.students.index'))
            ->post(route('admin.students.delete', $student->id))
            ->assertRedirect(route('admin.students.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('students', ['id' => $student->id]);
    }
}
