<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The enrolment row is written and removed in one place.
 *
 * Asking twice used to be two writes that could half happen, and a request that
 * lost the race to the unique index came back as an error page. Withdrawing a
 * request deleted the row with the query builder, so nothing recorded that the
 * student had ever been on the course and nothing held the row while it went.
 */
class EnrollmentPathTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_asking_twice_leaves_one_request_and_gets_a_refusal(): void
    {
        $course = Course::factory()->create();

        $this->post(route('front.message.enroll'), $this->request($course, 'mona@example.com'))
            ->assertSessionHasNoErrors();

        // The same address, the same course, a second time: the state of the
        // first request comes back as a message.
        $second = $this->from(route('front.show', [$course->category_id, $course->id]))
            ->post(route('front.message.enroll'), $this->request($course, 'mona@example.com'));

        $second->assertRedirect(route('front.show', [$course->category_id, $course->id]));
        $second->assertSessionHasErrors('enrollment');

        $this->assertSame(1, DB::table('course_student')->where('course_id', $course->id)->count());
        $this->assertSame(1, Student::where('email', 'mona@example.com')->count());
    }

    public function test_a_write_that_fails_leaves_no_student_behind(): void
    {
        $course = Course::factory()->create();

        // Make the second half of the write fail, the way a database fault would.
        DB::unprepared(
            "create trigger refuse_the_request before insert on course_student "
            ."begin select raise(abort, 'the request could not be written'); end;"
        );

        $this->post(route('front.message.enroll'), $this->request($course, 'new@example.com'));

        // The student row went back with the request: no half-written person.
        $this->assertSame(0, Student::where('email', 'new@example.com')->count());
        $this->assertSame(0, DB::table('course_student')->count());
    }

    public function test_cancelling_writes_down_who_ended_the_enrolment(): void
    {
        $student = $this->student();
        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);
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

    private function request(Course $course, string $email): array
    {
        return [
            'form_token' => $this->enrolFormToken(),
            'name' => 'Mona Ibrahim',
            'email' => $email,
            'speciality' => 'Backend',
            'course_id' => $course->id,
        ];
    }

    private function student(): Student
    {
        return Student::create([
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
            'password' => bcrypt('secret-password'),
            'email_verified_at' => now(),
        ]);
    }
}
