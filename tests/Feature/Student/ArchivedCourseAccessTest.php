<?php

namespace Tests\Feature\Student;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Archiving a course takes it off the catalogue and stops new enrolments. It
 * does not end the course for the students already on it: they paid for it, and
 * they keep their access until they finish it.
 */
class ArchivedCourseAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    private function studentOn(Course $course, string $status = 'approve'): Student
    {
        $student = Student::create([
            'name' => 'Amina Salah',
            'email' => 'amina' . $status . '@example.test',
            'speciality' => 'Backend',
            'password' => Hash::make('secret-password'),
            'email_verified_at' => now(),
        ]);

        $student->courses()->attach($course->id, ['status' => $status]);

        return $student;
    }

    public function test_a_student_on_an_archived_course_keeps_the_lessons_link_and_can_open_a_lesson(): void
    {
        $course = Course::factory()->create(['name' => 'Laravel From The Start']);
        $lesson = Lesson::factory()->for($course)->create(['position' => 1, 'visibility' => 'published']);
        $student = $this->studentOn($course);

        $course->archive();

        $this->actingAs($student, 'student')
            ->get(route('student.enrollments'))
            ->assertOk()
            ->assertSee(route('student.courses.show', $course->id), false);

        $this->actingAs($student, 'student')
            ->get(route('student.courses.show', $course->id))
            ->assertOk();

        $this->actingAs($student, 'student')
            ->get(route('student.lessons.show', $lesson->id))
            ->assertOk();
    }

    public function test_a_student_whose_request_is_still_waiting_gets_no_lessons_link_even_after_archiving(): void
    {
        $course = Course::factory()->create();
        $student = $this->studentOn($course, 'pending');

        $course->archive();

        $this->actingAs($student, 'student')
            ->get(route('student.enrollments'))
            ->assertOk()
            ->assertDontSee(route('student.courses.show', $course->id), false);
    }

    public function test_the_archive_confirmation_names_the_students_who_keep_access(): void
    {
        $this->signInAsAdmin();

        $course = Course::factory()->create(['name' => 'Laravel From The Start', 'capacity' => 20]);
        $this->studentOn($course, 'approve');

        $response = $this->get(route('admin.courses.index'));

        $response->assertOk();
        $response->assertSee(
            __('admin.courses.archive_confirm', ['name' => $course->name, 'count' => 1]),
            false
        );
    }

    public function test_the_archive_confirmation_says_when_nobody_is_enrolled(): void
    {
        $this->signInAsAdmin();

        $course = Course::factory()->create(['name' => 'An Empty Course']);

        $this->get(route('admin.courses.index'))
            ->assertOk()
            ->assertSee(__('admin.courses.archive_confirm_empty', ['name' => $course->name]), false);
    }
}
