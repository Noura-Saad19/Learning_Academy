<?php

namespace Tests\Feature\Admin;

use App\Models\Course;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_student_list_shows_every_student(): void
    {
        $this->signInAsAdmin();
        Student::factory()->create(['name' => 'Mona Ibrahim']);

        $response = $this->get(route('admin.students.index'));

        $response->assertOk();
        $response->assertSee('Mona Ibrahim');
    }

    public function test_an_admin_adds_a_student(): void
    {
        $this->signInAsAdmin();

        $response = $this->post(route('admin.students.store'), [
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
            'speciality' => 'Backend',
        ]);

        $response->assertRedirect(route('admin.students.index'));
        $this->assertDatabaseHas('students', ['email' => 'mona@example.com', 'speciality' => 'Backend']);
    }

    public function test_a_student_needs_an_email(): void
    {
        $this->signInAsAdmin();

        $response = $this->post(route('admin.students.store'), ['email' => '']);

        $response->assertSessionHasErrors('email');
        $this->assertDatabaseCount('students', 0);
    }

    public function test_a_student_email_cannot_be_used_twice(): void
    {
        $this->signInAsAdmin();
        Student::factory()->create(['email' => 'mona@example.com']);

        $response = $this->post(route('admin.students.store'), ['email' => 'mona@example.com']);

        $response->assertSessionHasErrors('email');
        $this->assertDatabaseCount('students', 1);
    }

    public function test_an_admin_updates_a_student(): void
    {
        $this->signInAsAdmin();
        $student = Student::factory()->create(['name' => 'Mona', 'email' => 'mona@example.com']);

        $response = $this->from(route('admin.students.index'))->post(route('admin.students.update'), [
            'id' => $student->id,
            'name' => 'Mona Ibrahim',
            'email' => 'mona.ibrahim@example.com',
            'speciality' => 'Backend',
        ]);

        $response->assertRedirect(route('admin.students.index'));
        $this->assertDatabaseHas('students', [
            'id' => $student->id,
            'name' => 'Mona Ibrahim',
            'email' => 'mona.ibrahim@example.com',
            'speciality' => 'Backend',
        ]);
    }

    public function test_an_admin_deletes_a_student(): void
    {
        $this->signInAsAdmin();
        $student = Student::factory()->create();

        $response = $this->from(route('admin.students.index'))->post(route('admin.students.delete', $student->id));

        $response->assertRedirect(route('admin.students.index'));
        $this->assertDatabaseMissing('students', ['id' => $student->id]);
    }

    public function test_the_student_course_page_lists_the_enrolled_courses(): void
    {
        $this->signInAsAdmin();
        $student = Student::factory()->create();
        $course = Course::factory()->create(['name' => 'PHP Basics']);
        $student->courses()->attach($course->id, ['status' => 'pending']);

        $response = $this->get(route('admin.students.showCourses', $student->id));

        $response->assertOk();
        $response->assertSee('PHP Basics');
    }

    public function test_an_admin_enrols_a_student_on_a_course(): void
    {
        $this->signInAsAdmin();
        $student = Student::factory()->create();
        $course = Course::factory()->create();

        $response = $this->post(route('admin.students.storeCourse', $student->id), [
            'course_id' => $course->id,
        ]);

        $response->assertRedirect(route('admin.students.showCourses', $student->id));
        $this->assertDatabaseHas('course_student', [
            'student_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'pending',
        ]);
    }

    public function test_enrolling_a_student_needs_a_real_course(): void
    {
        $this->signInAsAdmin();
        $student = Student::factory()->create();

        $response = $this->post(route('admin.students.storeCourse', $student->id), ['course_id' => 999]);

        $response->assertSessionHasErrors('course_id');
        $this->assertDatabaseCount('course_student', 0);
    }

    public function test_a_student_can_be_saved_without_changing_the_email(): void
    {
        $this->signInAsAdmin();
        $student = Student::factory()->create(['name' => 'Mona', 'email' => 'mona@example.com']);

        $response = $this->from(route('admin.students.index'))->post(route('admin.students.update'), [
            'id' => $student->id,
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
            'speciality' => 'Backend',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('students', [
            'id' => $student->id,
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
        ]);
    }

    public function test_a_student_email_has_to_look_like_an_email(): void
    {
        $this->signInAsAdmin();

        $response = $this->post(route('admin.students.store'), [
            'name' => 'Mona',
            'email' => 'not-an-email',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertDatabaseCount('students', 0);
    }
}
