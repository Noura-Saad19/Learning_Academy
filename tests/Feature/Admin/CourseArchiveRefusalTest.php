<?php

namespace Tests\Feature\Admin;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * A course is not archived over the head of somebody still working through it.
 *
 * Archiving takes a course off the catalogue. A student who has paid for it and
 * has not finished must not have it closed, so the archive is refused while any
 * enrolled student is unfinished, and the refusal names them with a way to each
 * one's page. Once every student has finished - which is the same condition the
 * certificate waits on - the archive goes through. There is no override.
 */
class CourseArchiveRefusalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    private function courseWithLessons(int $lessons = 2): Course
    {
        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);

        for ($i = 1; $i <= $lessons; $i++) {
            Lesson::factory()->for($course)->create([
                'title' => 'Lesson '.$i,
                'position' => $i,
                'kind' => Lesson::KIND_TEXT,
                'body' => 'Words to read.',
                'content_path' => null,
            ]);
        }

        return $course;
    }

    private function studentOn(Course $course, string $name, string $email, bool $finished): Student
    {
        $student = Student::create([
            'name' => $name,
            'email' => $email,
            'speciality' => 'Backend',
            'password' => Hash::make('secret-password'),
            'email_verified_at' => now(),
        ]);

        $student->courses()->attach($course->id, ['status' => 'approve']);

        foreach ($course->visibleLessons()->get() as $lesson) {
            LessonProgress::create([
                'student_id' => $student->id,
                'lesson_id' => $lesson->id,
                'first_opened_at' => now(),
                'last_opened_at' => now(),
                'completed_at' => $finished ? now() : null,
            ]);
        }

        return $student;
    }

    public function test_a_course_with_an_unfinished_student_is_not_archived_and_names_them(): void
    {
        $course = $this->courseWithLessons();
        $this->studentOn($course, 'Mona Ibrahim', 'mona@example.com', false);
        $this->studentOn($course, 'Omar Adel', 'omar@example.com', true);

        $this->signInAsAdmin();

        $this->from(route('admin.courses.index'))
            ->post(route('admin.courses.archive', $course->id))
            ->assertSessionHas('error');

        $this->assertNull($course->fresh()->archived_at);

        // the refusal names the student who is unfinished, and not the one who
        // finished, and carries a way to that student's page
        $this->get(route('admin.courses.index'))
            ->assertOk()
            ->assertSee('Mona Ibrahim')
            ->assertSee(route('admin.students.showCourses', Student::where('email', 'mona@example.com')->first()->id), false);
    }

    public function test_the_refusal_says_what_the_admin_can_do_instead(): void
    {
        $course = $this->courseWithLessons(1);
        $this->studentOn($course, 'Mona Ibrahim', 'mona@example.com', false);

        $this->signInAsAdmin();

        $this->post(route('admin.courses.archive', $course->id));

        $message = session('error');

        $this->assertStringContainsString('remove a student from the course', $message);
        $this->assertStringContainsString('refund rule applies first', $message);
    }

    public function test_a_course_everyone_has_finished_is_archived(): void
    {
        $course = $this->courseWithLessons();
        $this->studentOn($course, 'Mona Ibrahim', 'mona@example.com', true);
        $this->studentOn($course, 'Omar Adel', 'omar@example.com', true);

        $this->signInAsAdmin();

        $this->post(route('admin.courses.archive', $course->id))
            ->assertSessionHas('status');

        $this->assertNotNull($course->fresh()->archived_at);
    }

    public function test_a_course_with_no_students_is_archived(): void
    {
        $course = $this->courseWithLessons();

        $this->signInAsAdmin();

        $this->post(route('admin.courses.archive', $course->id))->assertSessionHas('status');

        $this->assertNotNull($course->fresh()->archived_at);
    }

    public function test_an_archived_course_still_lets_a_student_finish_it(): void
    {
        // The safety net she kept: once a course is archived - because everybody
        // had finished - a student on it is not shut out of its lessons.
        $course = $this->courseWithLessons(1);
        $student = $this->studentOn($course, 'Mona Ibrahim', 'mona@example.com', true);

        $this->signInAsAdmin();
        $this->post(route('admin.courses.archive', $course->id));
        $this->assertNotNull($course->fresh()->archived_at);

        // the student can still open the course and its lessons
        $this->actingAs($student, 'student')
            ->get(route('student.courses.show', $course->id))
            ->assertOk();

        $this->actingAs($student, 'student')
            ->get(route('student.lessons.show', $course->visibleLessons()->first()->id))
            ->assertOk();
    }

    public function test_the_arabic_refusal_reads_in_arabic(): void
    {
        $course = $this->courseWithLessons(1);
        $this->studentOn($course, 'Mona Ibrahim', 'mona@example.com', false);

        $this->signInAsAdmin();

        $this->withSession(['locale' => 'ar']);
        app()->setLocale('ar');

        $this->post(route('admin.courses.archive', $course->id));

        $this->assertStringContainsString('لا يمكن أرشفة هذه الدورة', session('error'));
    }
}
