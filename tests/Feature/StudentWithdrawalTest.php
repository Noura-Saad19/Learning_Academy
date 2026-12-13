<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * A request the student withdraws is written down.
 *
 * The admin's list and the trainer's roster both record a removal through
 * RemoveEnrollment, so the place is freed and the history is kept. The student
 * withdrawing their own request deleted the row with the query builder and
 * nothing else, so the request simply vanished: no record that they had asked,
 * and no lock to keep an approval from landing on the row in the same moment.
 *
 * Only a request that is still waiting can go. Once the academy has answered,
 * the decision is theirs to change.
 */
class StudentWithdrawalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_withdrawing_a_request_writes_down_who_ended_it(): void
    {
        $student = $this->student();
        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);

        // the row may have been put there by the academy rather than asked for
        // by the student; withdrawing it is the same act either way
        $student->courses()->attach($course->id, ['status' => 'pending']);

        $this->actingAs($student, 'student')
            ->from(route('student.enrollments'))
            ->post(route('student.enrollments.cancel', $course->id))
            ->assertRedirect(route('student.enrollments'));

        $this->assertDatabaseMissing('course_student', [
            'student_id' => $student->id,
            'course_id' => $course->id,
        ]);

        $this->assertDatabaseHas('enrollment_removals', [
            'student_id' => $student->id,
            'course_id' => $course->id,
            'status_at_removal' => 'pending',
            'removed_by_type' => Student::class,
            'removed_by_id' => $student->id,
            'removed_by_name' => $student->name,
        ]);
    }

    public function test_a_request_the_academy_has_answered_cannot_be_withdrawn(): void
    {
        $student = $this->student();
        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $student->courses()->attach($course->id, ['status' => 'approve']);

        $response = $this->actingAs($student, 'student')
            ->from(route('student.enrollments'))
            ->post(route('student.enrollments.cancel', $course->id));

        $response->assertSessionHasErrorsIn('student', ['enrollment' => 'That request has already been answered, so it cannot be cancelled here.']);

        $this->assertDatabaseHas('course_student', [
            'student_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'approve',
        ]);
        $this->assertDatabaseCount('enrollment_removals', 0);
    }

    public function test_withdrawing_a_request_that_is_not_there_is_not_found(): void
    {
        $student = $this->student();
        $course = Course::factory()->create();

        $this->actingAs($student, 'student')
            ->post(route('student.enrollments.cancel', $course->id))
            ->assertNotFound();

        $this->assertDatabaseCount('enrollment_removals', 0);
    }

    private function student(): Student
    {
        return Student::create([
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
            'speciality' => 'Backend',
            'password' => Hash::make('midnight-academy-472'),
            'email_verified_at' => now(),
        ]);
    }
}
