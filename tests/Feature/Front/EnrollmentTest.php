<?php

namespace Tests\Feature\Front;

use App\Models\Course;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EnrollmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_a_visitor_enrols_with_a_new_email(): void
    {
        $course = Course::factory()->create();

        $response = $this->from(route('front.show', [$course->category_id, $course->id]))
            ->post(route('front.message.enroll'), [
                'name' => 'Mona Ibrahim',
                'email' => 'mona@example.com',
                'speciality' => 'Backend',
                'course_id' => $course->id,
            ]);

        $response->assertRedirect(route('front.show', [$course->category_id, $course->id]));

        $student = Student::where('email', 'mona@example.com')->firstOrFail();
        $this->assertSame('Mona Ibrahim', $student->name);
        $this->assertDatabaseHas('course_student', [
            'student_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'pending',
        ]);
    }

    public function test_enrolling_again_with_a_known_email_reuses_the_student(): void
    {
        $course = Course::factory()->create();
        $student = Student::factory()->create(['name' => 'Mona', 'email' => 'mona@example.com']);

        $this->post(route('front.message.enroll'), [
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
            'speciality' => '',
            'course_id' => $course->id,
        ]);

        $this->assertSame(1, Student::count());
        $this->assertSame('Mona Ibrahim', $student->fresh()->name);
        $this->assertDatabaseHas('course_student', [
            'student_id' => $student->id,
            'course_id' => $course->id,
        ]);
    }

    public function test_enrolling_without_a_name_or_a_speciality_is_accepted(): void
    {
        $course = Course::factory()->create();

        $this->post(route('front.message.enroll'), [
            'email' => 'newcomer@example.com',
            'course_id' => $course->id,
        ])->assertSessionHasNoErrors();

        $student = Student::where('email', 'newcomer@example.com')->firstOrFail();
        $this->assertSame('newcomer', $student->name);
        $this->assertNull($student->speciality);
        $this->assertDatabaseHas('course_student', [
            'student_id' => $student->id,
            'course_id' => $course->id,
        ]);
    }

    public function test_enrolling_again_without_a_name_keeps_the_name_on_record(): void
    {
        $course = Course::factory()->create();
        $student = Student::factory()->create([
            'name' => 'Mona',
            'email' => 'mona@example.com',
            'speciality' => 'Backend',
        ]);

        $this->post(route('front.message.enroll'), [
            'email' => 'mona@example.com',
            'course_id' => $course->id,
        ])->assertSessionHasNoErrors();

        $student->refresh();
        $this->assertSame('Mona', $student->name);
        $this->assertSame('Backend', $student->speciality);
    }

    public function test_enrolling_needs_a_valid_email_and_a_real_course(): void
    {
        $response = $this->post(route('front.message.enroll'), [
            'email' => 'not-an-email',
            'course_id' => 999,
        ]);

        $response->assertSessionHasErrors(['email', 'course_id']);
        $this->assertDatabaseCount('students', 0);
        $this->assertDatabaseCount('course_student', 0);
    }

    public function test_an_admin_approves_an_enrolment(): void
    {
        $this->signInAsAdmin();
        $course = Course::factory()->create();
        $student = Student::factory()->create();
        $student->courses()->attach($course->id, ['status' => 'pending']);

        $response = $this->from(route('admin.students.showCourses', $student->id))
            ->post(route('admin.students.approveCourses', [$student->id, $course->id]));

        $response->assertRedirect(route('admin.students.showCourses', $student->id));
        $this->assertSame('approve', $this->enrollmentStatus($student->id, $course->id));
    }

    public function test_an_admin_rejects_an_enrolment(): void
    {
        $this->signInAsAdmin();
        $course = Course::factory()->create();
        $student = Student::factory()->create();
        $student->courses()->attach($course->id, ['status' => 'pending']);

        $response = $this->from(route('admin.students.showCourses', $student->id))
            ->post(route('admin.students.rejectCourses', [$student->id, $course->id]));

        $response->assertRedirect(route('admin.students.showCourses', $student->id));
        $this->assertSame('reject', $this->enrollmentStatus($student->id, $course->id));
    }

    private function enrollmentStatus(int $studentId, int $courseId): ?string
    {
        return DB::table('course_student')
            ->where('student_id', $studentId)
            ->where('course_id', $courseId)
            ->value('status');
    }
}
