<?php

namespace Tests\Feature\Admin;

use App\Models\Course;
use App\Models\Student;
use App\Notifications\EnrollmentDecided;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Assigning a course by hand, when the student already has a row for it.
 *
 * A rejection was the admin's own earlier decision, so assigning the course
 * does not overturn it on its own: the form asks first, and the server refuses
 * a reversal nobody confirmed. An approval says the student is already enrolled
 * rather than approving again, and a request still waiting is answered in the
 * queue, not here.
 */
class AssignCourseTest extends TestCase
{
    use RefreshDatabase;

    private function enroll(Student $student, Course $course, string $status): void
    {
        $student->courses()->attach($course->id, ['status' => $status]);
    }

    private function statusOf(Student $student, Course $course): string
    {
        return (string) $student->courses()->where('courses.id', $course->id)->first()->pivot->status;
    }

    public function test_assigning_a_course_the_student_was_rejected_from_changes_nothing_until_it_is_confirmed(): void
    {
        Notification::fake();
        $this->signInAsAdmin();

        $course = Course::factory()->create(['name' => 'Programming Course 4']);
        $student = Student::factory()->create();
        $this->enroll($student, $course, 'reject');

        $this->from(route('admin.students.addCourse', $student->id))
            ->post(route('admin.students.storeCourse', $student->id), ['course_id' => $course->id])
            ->assertRedirect(route('admin.students.addCourse', $student->id))
            ->assertSessionHasErrors('course_id');

        $this->assertSame('reject', $this->statusOf($student, $course));
        Notification::assertNothingSent();
    }

    public function test_a_confirmed_assignment_approves_the_rejected_row_and_tells_the_student(): void
    {
        Notification::fake();
        $this->signInAsAdmin();

        $course = Course::factory()->create(['name' => 'Programming Course 4']);
        $student = Student::factory()->create();
        $this->enroll($student, $course, 'reject');

        $this->post(route('admin.students.storeCourse', $student->id), [
            'course_id' => $course->id,
            'confirm_approve' => '1',
        ])->assertRedirect(route('admin.students.showCourses', $student->id))
            ->assertSessionHas('status', __('admin.decisions.course_approved'));

        $this->assertSame('approve', $this->statusOf($student, $course));
        Notification::assertSentTo($student, EnrollmentDecided::class);
    }

    public function test_assigning_a_course_the_student_already_has_says_so_and_changes_nothing(): void
    {
        Notification::fake();
        $this->signInAsAdmin();

        $course = Course::factory()->create(['name' => 'Programming Course 4']);
        $student = Student::factory()->create();
        $this->enroll($student, $course, 'approve');

        $this->post(route('admin.students.storeCourse', $student->id), ['course_id' => $course->id])
            ->assertRedirect(route('admin.students.showCourses', $student->id))
            ->assertSessionHas('status', __('admin.decisions.course_already_enrolled', ['course' => $course->name]))
            ->assertSessionMissing('errors');

        $this->assertSame('approve', $this->statusOf($student, $course));
        Notification::assertNothingSent();
    }

    public function test_assigning_a_course_the_student_is_waiting_on_leaves_the_request_to_the_queue(): void
    {
        Notification::fake();
        $this->signInAsAdmin();

        $course = Course::factory()->create(['name' => 'Programming Course 4']);
        $student = Student::factory()->create();
        $this->enroll($student, $course, 'pending');

        $this->post(route('admin.students.storeCourse', $student->id), ['course_id' => $course->id])
            ->assertRedirect(route('admin.students.showCourses', $student->id))
            ->assertSessionHas('status', __('admin.decisions.course_already_waiting', ['course' => $course->name]))
            ->assertSessionMissing('errors');

        $this->assertSame('pending', $this->statusOf($student, $course));
        Notification::assertNothingSent();
    }

    public function test_a_course_the_student_never_had_is_assigned_as_before(): void
    {
        Notification::fake();
        $this->signInAsAdmin();

        $course = Course::factory()->create(['name' => 'Programming Course 4']);
        $student = Student::factory()->create();

        $this->post(route('admin.students.storeCourse', $student->id), ['course_id' => $course->id])
            ->assertRedirect(route('admin.students.showCourses', $student->id))
            ->assertSessionHas('status', __('admin.decisions.course_assigned'));

        $this->assertSame('approve', $this->statusOf($student, $course));
    }

    public function test_the_form_carries_the_box_that_asks_before_a_rejection_is_reversed(): void
    {
        $this->signInAsAdmin();

        $rejected = Course::factory()->create(['name' => 'Programming Course 4']);
        $other = Course::factory()->create(['name' => 'Programming Course 6']);
        $student = Student::factory()->create();
        $this->enroll($student, $rejected, 'reject');

        $response = $this->get(route('admin.students.addCourse', $student->id));

        $response->assertOk();
        // the box itself, its answer, and the course it is about
        $response->assertSee('data-course-rejected-modal', false);
        $response->assertSee(__('admin.students.rejected_confirm_body'));
        $response->assertSee('data-course-statuses', false);
        // the map the script reads, as the attribute escapes it
        $response->assertSee('&quot;' . $rejected->id . '&quot;:&quot;reject&quot;', false);
        $response->assertDontSee('&quot;' . $other->id . '&quot;:', false);
        // and it starts unanswered, so the server refuses a reversal nobody
        // confirmed
        $response->assertSee('name="confirm_approve" value="0"', false);
    }
}
