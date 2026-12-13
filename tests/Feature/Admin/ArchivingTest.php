<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Course;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Archiving is the reversible answer for a record that cannot be deleted
 * because it still has history behind it: a course with enrolments, a student
 * with requests.
 *
 * The rule these tests hold to is the same everywhere: an archived course is
 * off the public site and takes no new enrolments, an archived student is out
 * of the working lists, and neither of them is treated as deleted anywhere.
 */
class ArchivingTest extends TestCase
{
    use RefreshDatabase;

    private function enroll(Student $student, Course $course, string $status = 'pending'): void
    {
        $student->courses()->attach($course->id, ['status' => $status]);
    }

    public function test_archiving_a_course_takes_it_off_the_public_site(): void
    {
        $this->seedSiteWideContent();
        $this->signInAsAdmin();

        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);

        // while it is live the public site offers it, so the checks below are
        // about the archiving and not about a page that never showed it
        $this->get(route('front.homepage'))->assertSee('Laravel From Scratch');
        $this->get(route('front.courses.category', $course->category_id))->assertSee('Laravel From Scratch');

        $this->from(route('admin.courses.index'))
            ->post(route('admin.courses.archive', $course->id))
            ->assertRedirect(route('admin.courses.index'));

        $this->assertNotNull($course->fresh()->archived_at);

        // the homepage does not offer it, and does not count it as a course
        $home = $this->get(route('front.homepage'));
        $home->assertOk();
        $home->assertDontSee('Laravel From Scratch');
        $home->assertViewHas('courses_count', 0);

        // nor does its category page
        $this->get(route('front.courses.category', $course->category_id))
            ->assertOk()
            ->assertDontSee('Laravel From Scratch');

        // and its own page is gone for a visitor, so there is no form to post
        $this->get(route('front.show', [$course->category_id, $course->id]))
            ->assertNotFound();
    }

    public function test_an_archived_course_stays_in_the_admin_and_can_come_back(): void
    {
        $this->seedSiteWideContent();
        $this->signInAsAdmin();

        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $this->post(route('admin.courses.archive', $course->id));

        // still listed, still editable, and marked as archived
        $this->get(route('admin.courses.index'))
            ->assertOk()
            ->assertSee('Laravel From Scratch')
            ->assertSee('Archived');
        $this->get(route('admin.courses.edit', $course->id))->assertOk();

        $this->from(route('admin.courses.index'))
            ->post(route('admin.courses.unarchive', $course->id))
            ->assertRedirect(route('admin.courses.index'));

        $this->assertNull($course->fresh()->archived_at);

        // and it is back on the public site
        $this->get(route('front.show', [$course->category_id, $course->id]))
            ->assertOk()
            ->assertSee('Laravel From Scratch');
        $this->get(route('front.courses.category', $course->category_id))
            ->assertOk()
            ->assertSee('Laravel From Scratch');
    }

    public function test_archiving_a_student_keeps_them_and_their_history_in_the_admin(): void
    {
        $this->signInAsAdmin();

        $student = Student::factory()->create(['name' => 'Mona Fathy']);
        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $this->enroll($student, $course, 'approve');

        $this->from(route('admin.students.index'))
            ->post(route('admin.students.archive', $student->id))
            ->assertRedirect(route('admin.students.index'));

        $this->assertNotNull($student->fresh()->archived_at);

        $this->get(route('admin.students.index'))
            ->assertOk()
            ->assertSee('Mona Fathy')
            ->assertSee('Archived');

        // the course the student holds is untouched
        $this->get(route('admin.students.showCourses', $student->id))
            ->assertOk()
            ->assertSee('Laravel From Scratch');
        $this->assertDatabaseHas('course_student', [
            'student_id' => $student->id,
            'course_id' => $course->id,
        ]);
    }

    public function test_a_student_can_be_unarchived(): void
    {
        $this->signInAsAdmin();

        $student = Student::factory()->create(['name' => 'Mona Fathy']);
        $this->post(route('admin.students.archive', $student->id));

        $this->from(route('admin.students.index'))
            ->post(route('admin.students.unarchive', $student->id))
            ->assertRedirect(route('admin.students.index'));

        $this->assertNull($student->fresh()->archived_at);
    }

    public function test_an_archived_course_takes_no_new_request(): void
    {
        Mail::fake();

        $course = Course::factory()->create();
        $course->archive();
        $student = Student::factory()->create(['email_verified_at' => now()]);

        $response = $this->actingAs($student, 'student')
            ->post(route('student.enrollments.request', $course->id));

        $response->assertSessionHasErrorsIn('student', 'enrollment');
        $this->assertDatabaseCount('course_student', 0);
    }

    public function test_a_closed_account_is_not_enrolled_again(): void
    {
        Mail::fake();

        $course = Course::factory()->create();
        $student = Student::factory()->create([
            'email' => 'mona@example.com',
            'email_verified_at' => now(),
        ]);
        $student->archive();

        $response = $this->actingAs($student, 'student')
            ->post(route('student.enrollments.request', $course->id));

        $response->assertSessionHasErrorsIn('student', 'enrollment');
        $this->assertDatabaseCount('course_student', 0);
        $this->assertDatabaseCount('students', 1);
    }

    public function test_an_archived_course_cannot_be_assigned_from_the_admin(): void
    {
        $this->signInAsAdmin();

        $student = Student::factory()->create();
        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $course->archive();

        $response = $this->from(route('admin.students.showCourses', $student->id))
            ->post(route('admin.students.storeCourse', $student->id), ['course_id' => $course->id]);

        $response->assertSessionHasErrorsIn('admin', 'course_id');
        $this->assertDatabaseCount('course_student', 0);

        // and the form does not offer it in the first place
        $this->get(route('admin.students.addCourse', $student->id))
            ->assertOk()
            ->assertDontSee('Laravel From Scratch');
    }

    public function test_the_dashboard_counts_the_active_records_and_reports_the_archived_ones(): void
    {
        $this->signInAsAdmin();

        $category = Category::factory()->create(['name' => 'Programming']);
        $trainer = Trainer::factory()->create();

        Course::factory()->create(['category_id' => $category->id, 'trainer_id' => $trainer->id]);
        $archivedCourse = Course::factory()->create(['category_id' => $category->id, 'trainer_id' => $trainer->id]);
        $archivedCourse->archive();

        Student::factory()->create();
        Student::factory()->create()->archive();

        $response = $this->get(route('admin.home'));

        $response->assertOk();
        $response->assertViewHas('courses_count', 1);
        $response->assertViewHas('students_count', 1);
        $response->assertViewHas('archived_courses_count', 1);
        $response->assertViewHas('archived_students_count', 1);

        // the per-category chart follows the same rule
        $response->assertViewHas('courses_by_category', function ($categories) {
            return $categories->firstWhere('name', 'Programming')->courses_count === 1;
        });

        $response->assertSee('archived course');

        // the lists on the dashboard mark the archived records instead of
        // showing them as if they were live
        $response->assertSee('Archived');
    }

    public function test_the_request_queue_keeps_a_request_for_an_archived_course_and_says_so(): void
    {
        $this->signInAsAdmin();

        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $student = Student::factory()->create();
        $this->enroll($student, $course);
        $course->archive();

        $response = $this->get(route('admin.requests.index'));

        $response->assertOk();
        // the request is still waiting for an answer, marked rather than hidden
        $response->assertSee('Laravel From Scratch');
        $response->assertSee('Archived course');
    }

    public function test_the_request_queue_marks_a_request_from_an_archived_student(): void
    {
        $this->signInAsAdmin();

        $course = Course::factory()->create();
        $student = Student::factory()->create();
        $this->enroll($student, $course);
        $student->archive();

        $this->get(route('admin.requests.index'))
            ->assertOk()
            ->assertSee('Archived student');
    }
}
