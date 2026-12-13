<?php

namespace Tests\Feature\Admin;

use App\Mail\EnrollmentDecision;
use App\Models\Course;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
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

        $response->assertSessionHasErrorsIn('admin', 'email');
        $this->assertDatabaseCount('students', 0);
    }

    public function test_a_student_email_cannot_be_used_twice(): void
    {
        $this->signInAsAdmin();
        Student::factory()->create(['email' => 'mona@example.com']);

        $response = $this->post(route('admin.students.store'), ['email' => 'mona@example.com']);

        $response->assertSessionHasErrorsIn('admin', 'email');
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

        // an admin assigning a course has already made the decision, so the
        // row goes in approved rather than waiting for an answer
        $this->assertDatabaseHas('course_student', [
            'student_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'approve',
        ]);
    }

    public function test_assigning_a_course_does_not_leave_a_request_waiting(): void
    {
        $this->signInAsAdmin();
        $student = Student::factory()->create();
        $course = Course::factory()->create();

        $this->post(route('admin.students.storeCourse', $student->id), ['course_id' => $course->id]);

        $this->assertNotNull(DB::table('course_student')
            ->where('student_id', $student->id)
            ->value('created_at'));

        $this->get(route('admin.home'))->assertViewHas('pending_requests_count', 0);
    }

    public function test_assigning_the_same_course_twice_keeps_one_row(): void
    {
        $this->signInAsAdmin();
        $student = Student::factory()->create();
        $course = Course::factory()->create();

        foreach ([1, 2] as $attempt) {
            $this->post(route('admin.students.storeCourse', $student->id), ['course_id' => $course->id])
                ->assertRedirect(route('admin.students.showCourses', $student->id));
        }

        $this->assertSame(1, DB::table('course_student')->where('student_id', $student->id)->count());
    }

    public function test_assigning_a_course_answers_a_rejected_request(): void
    {
        $this->signInAsAdmin();
        $student = Student::factory()->create();
        $course = Course::factory()->create();
        $student->courses()->attach($course->id, ['status' => 'reject']);

        $this->post(route('admin.students.storeCourse', $student->id), ['course_id' => $course->id]);

        $this->assertDatabaseHas('course_student', [
            'student_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'approve',
        ]);
        $this->assertSame(1, DB::table('course_student')->where('student_id', $student->id)->count());
    }

    public function test_enrolling_a_student_needs_a_real_course(): void
    {
        $this->signInAsAdmin();
        $student = Student::factory()->create();

        $response = $this->post(route('admin.students.storeCourse', $student->id), ['course_id' => 999]);

        $response->assertSessionHasErrorsIn('admin', 'course_id');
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

        $response->assertSessionHasErrorsIn('admin', 'email');
        $this->assertDatabaseCount('students', 0);
    }

    public function test_the_edit_form_is_filled_with_the_student(): void
    {
        $this->signInAsAdmin();
        $student = Student::factory()->create([
            'name' => 'Mona Fathy',
            'email' => 'mona@example.test',
        ]);

        $response = $this->get(route('admin.students.edit', $student->id));

        $response->assertOk();
        $response->assertSee('Mona Fathy');
        $response->assertSee('mona@example.test');
    }

    public function test_the_add_course_form_offers_every_course(): void
    {
        $this->signInAsAdmin();
        $student = Student::factory()->create();
        Course::factory()->create(['name' => 'PHP Basics']);

        $response = $this->get(route('admin.students.addCourse', $student->id));

        $response->assertOk();
        $response->assertSee('PHP Basics');
    }

    public function test_a_student_can_be_added_without_a_name(): void
    {
        $this->signInAsAdmin();

        $response = $this->post(route('admin.students.store'), ['email' => 'mona.ibrahim@example.com']);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('admin.students.index'));

        // students.name cannot be empty, so a blank field falls back to the
        // part of the email before the @, the same rule the public enrolment
        // form uses
        $this->assertDatabaseHas('students', [
            'email' => 'mona.ibrahim@example.com',
            'name' => 'mona.ibrahim',
        ]);
    }

    public function test_a_blank_name_on_the_edit_form_keeps_the_name_the_student_has(): void
    {
        $this->signInAsAdmin();
        $student = Student::factory()->create(['name' => 'Mona Ibrahim', 'email' => 'mona@example.com']);

        $response = $this->from(route('admin.students.index'))->post(route('admin.students.update'), [
            'id' => $student->id,
            'name' => '',
            'email' => 'mona@example.com',
        ]);

        $response->assertRedirect(route('admin.students.index'));
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('students', ['id' => $student->id, 'name' => 'Mona Ibrahim']);
    }

    public function test_an_edit_says_it_was_saved(): void
    {
        $this->signInAsAdmin();
        $student = Student::factory()->create(['name' => 'Mona', 'email' => 'mona@example.com']);

        $response = $this->followingRedirects()
            ->from(route('admin.students.index'))
            ->post(route('admin.students.update'), [
                'id' => $student->id,
                'name' => 'Mona Ibrahim',
                'email' => 'mona@example.com',
            ]);

        $response->assertOk();
        $response->assertSee('Student updated.');
    }

    public function test_a_student_with_requests_on_record_is_not_deleted(): void
    {
        $this->signInAsAdmin();
        $student = Student::factory()->create(['name' => 'Mona Ibrahim']);
        $course = Course::factory()->create();
        $student->courses()->attach($course->id, ['status' => 'approve']);

        $response = $this->followingRedirects()
            ->from(route('admin.students.index'))
            ->post(route('admin.students.delete', $student->id));

        $response->assertOk();
        $response->assertSee('Mona Ibrahim has 1 course request on record, so the student cannot be deleted.');
        $response->assertSee('Archive the student instead');
        $response->assertDontSee('SQLSTATE');
        $this->assertDatabaseHas('students', ['id' => $student->id]);
    }

    public function test_assigning_a_course_answers_a_pending_request_and_emails_the_student(): void
    {
        Mail::fake();

        $this->signInAsAdmin();
        $student = Student::factory()->create(['email' => 'mona@example.com']);
        $course = Course::factory()->create();

        $student->courses()->attach($course->id, [
            'status' => 'pending',
            'created_at' => now()->subDays(2),
            'updated_at' => now()->subDays(2),
        ]);

        $this->post(route('admin.students.storeCourse', $student->id), ['course_id' => $course->id])
            ->assertRedirect(route('admin.students.showCourses', $student->id));

        // the same path the queue uses: the decision is recorded, dated, and
        // the student is told
        $row = DB::table('course_student')
            ->where('student_id', $student->id)
            ->where('course_id', $course->id)
            ->first();

        $this->assertSame('approve', $row->status);
        $this->assertTrue(
            Carbon::parse($row->updated_at)->greaterThan(Carbon::parse($row->created_at)),
            'the decision should be dated'
        );

        Mail::assertSent(EnrollmentDecision::class, function ($mail) use ($student, $course) {
            return $mail->hasTo('mona@example.com')
                && $mail->status === 'approve'
                && $mail->course->id === $course->id;
        });
    }

    public function test_assigning_a_course_that_is_already_approved_sends_no_second_email(): void
    {
        Mail::fake();

        $this->signInAsAdmin();
        $student = Student::factory()->create();
        $course = Course::factory()->create();
        $student->courses()->attach($course->id, ['status' => 'approve']);

        $this->post(route('admin.students.storeCourse', $student->id), ['course_id' => $course->id]);

        Mail::assertNothingSent();
        $this->assertDatabaseHas('course_student', [
            'student_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'approve',
        ]);
    }
}
