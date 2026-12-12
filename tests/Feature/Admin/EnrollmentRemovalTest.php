<?php

namespace Tests\Feature\Admin;

use App\Models\Course;
use App\Models\EnrollmentRemoval;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * "Remove this student from this course" deletes the course_student row, which
 * was the only place the enrolment was written down. The removal itself is
 * recorded, with the admin who did it and when, so the history is traceable
 * after the row is gone.
 */
class EnrollmentRemovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_removes_a_student_from_a_course_and_the_removal_is_recorded(): void
    {
        $admin = $this->signInAsAdmin();

        $student = Student::factory()->create(['name' => 'Mona Fathy', 'email' => 'mona@example.com']);
        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $student->courses()->attach($course->id, ['status' => 'approve']);

        $response = $this->from(route('admin.students.showCourses', $student->id))
            ->post(route('admin.students.removeCourse', [$student->id, $course->id]));

        $response->assertRedirect(route('admin.students.showCourses', $student->id));

        // the enrolment is gone
        $this->assertDatabaseMissing('course_student', [
            'student_id' => $student->id,
            'course_id' => $course->id,
        ]);

        // and the removal is on record, with who did it and what the row said
        $this->assertDatabaseHas('enrollment_removals', [
            'student_id' => $student->id,
            'student_name' => 'Mona Fathy',
            'student_email' => 'mona@example.com',
            'course_id' => $course->id,
            'course_name' => 'Laravel From Scratch',
            'status_at_removal' => 'approve',
            'admin_id' => $admin->id,
            'removed_by_name' => $admin->username,
        ]);

        $this->assertNotNull(EnrollmentRemoval::firstOrFail()->removed_at);
    }

    public function test_the_removal_is_shown_on_the_students_page(): void
    {
        $admin = $this->signInAsAdmin();

        $student = Student::factory()->create();
        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $student->courses()->attach($course->id, ['status' => 'pending']);

        $this->post(route('admin.students.removeCourse', [$student->id, $course->id]));

        $response = $this->get(route('admin.students.showCourses', $student->id));

        $response->assertOk();
        $response->assertSee('Removed from courses');
        $response->assertSee('Laravel From Scratch');
        $response->assertSee($admin->username);
        $response->assertSee('Pending');
    }

    public function test_removing_a_course_the_student_does_not_have_is_not_found(): void
    {
        $this->signInAsAdmin();

        $student = Student::factory()->create();
        $course = Course::factory()->create();

        $this->post(route('admin.students.removeCourse', [$student->id, $course->id]))
            ->assertNotFound();

        $this->assertDatabaseCount('enrollment_removals', 0);
    }

    public function test_the_removal_record_survives_the_student_being_deleted(): void
    {
        $this->signInAsAdmin();

        $student = Student::factory()->create(['name' => 'Mona Fathy']);
        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $student->courses()->attach($course->id, ['status' => 'reject']);

        $this->post(route('admin.students.removeCourse', [$student->id, $course->id]));

        // with the removal gone the student holds nothing, so the plain delete
        // is allowed again: this is the dead end the archiving work came from
        $this->from(route('admin.students.index'))
            ->post(route('admin.students.delete', $student->id))
            ->assertRedirect(route('admin.students.index'));

        $this->assertDatabaseMissing('students', ['id' => $student->id]);

        // the record still says who was removed from what
        $this->assertDatabaseHas('enrollment_removals', [
            'student_name' => 'Mona Fathy',
            'course_name' => 'Laravel From Scratch',
            'status_at_removal' => 'reject',
        ]);
    }

    public function test_removing_the_enrolment_leaves_the_course_deletable_again(): void
    {
        $this->signInAsAdmin();

        $student = Student::factory()->create();
        $course = Course::factory()->create(['img' => 'nonexistent-photo.png']);
        $student->courses()->attach($course->id, ['status' => 'approve']);

        $this->post(route('admin.students.removeCourse', [$student->id, $course->id]));

        $this->from(route('admin.courses.index'))
            ->post(route('admin.courses.delete', $course->id))
            ->assertRedirect(route('admin.courses.index'));

        $this->assertDatabaseMissing('courses', ['id' => $course->id]);
    }
}
