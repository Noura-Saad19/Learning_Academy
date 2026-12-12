<?php

namespace Tests\Feature\Front;

use App\Mail\EnrollmentSubmitted;
use App\Models\Course;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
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
                'form_token' => $this->enrolFormToken(),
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
            'form_token' => $this->enrolFormToken(),
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
            'speciality' => '',
            'course_id' => $course->id,
        ]);

        $this->assertSame(1, Student::count());

        // The address links the request to the row; it never rewrites it. An
        // anonymous post used to change the name on somebody else's account.
        $this->assertSame('Mona', $student->fresh()->name);
        $this->assertDatabaseHas('course_student', [
            'student_id' => $student->id,
            'course_id' => $course->id,
        ]);
    }

    public function test_enrolling_without_a_speciality_is_accepted(): void
    {
        $course = Course::factory()->create();

        $this->post(route('front.message.enroll'), [
            'form_token' => $this->enrolFormToken(),
            'name' => 'Nada Samir',
            'email' => 'newcomer@example.com',
            'course_id' => $course->id,
        ])->assertSessionHasNoErrors();

        $student = Student::where('email', 'newcomer@example.com')->firstOrFail();
        $this->assertSame('Nada Samir', $student->name);
        $this->assertNull($student->speciality);
        $this->assertDatabaseHas('course_student', [
            'student_id' => $student->id,
            'course_id' => $course->id,
        ]);
    }

    public function test_enrolling_needs_a_name(): void
    {
        $course = Course::factory()->create();

        foreach ([null, '', '   '] as $name) {
            $this->post(route('front.message.enroll'), [
                'form_token' => $this->enrolFormToken(),
                'name' => $name,
                'email' => 'newcomer@example.com',
                'course_id' => $course->id,
            ])->assertSessionHasErrors('name');
        }

        $this->assertDatabaseMissing('students', ['email' => 'newcomer@example.com']);
        $this->assertDatabaseCount('course_student', 0);
    }

    public function test_enrolling_again_under_another_name_keeps_the_name_on_record(): void
    {
        $course = Course::factory()->create();
        $student = Student::factory()->create([
            'name' => 'Mona',
            'email' => 'mona@example.com',
            'speciality' => 'Backend',
        ]);

        $this->post(route('front.message.enroll'), [
            'form_token' => $this->enrolFormToken(),
            'name' => 'Someone Else',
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
            'form_token' => $this->enrolFormToken(),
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

    public function test_asking_for_the_same_course_twice_keeps_one_row(): void
    {
        Mail::fake();

        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);

        $request = [
            'name' => 'Mona',
            'email' => 'mona@example.com',
            'course_id' => $course->id,
            'form_token' => $this->enrolFormToken(),
        ];

        $this->post(route('front.message.enroll'), $request);

        $response = $this->post(route('front.message.enroll'), $request);

        $response->assertSessionHasErrors(['enrollment' => 'You already asked for Laravel From Scratch. We will email you as soon as there is an answer.']);

        $student = Student::where('email', 'mona@example.com')->firstOrFail();

        $this->assertSame(1, DB::table('course_student')->where('student_id', $student->id)->count());
        $this->assertSame('pending', $this->enrollmentStatus($student->id, $course->id));

        // the second ask is refused before it reaches the mail, so the student
        // and the admins hear about it once
        Mail::assertSent(EnrollmentSubmitted::class, 1);
    }

    public function test_asking_again_for_a_course_already_approved_changes_nothing(): void
    {
        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $student = Student::factory()->create(['email' => 'mona@example.com']);
        $student->courses()->attach($course->id, ['status' => 'approve']);

        $response = $this->post(route('front.message.enroll'), [
            'form_token' => $this->enrolFormToken(),
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
            'course_id' => $course->id,
        ]);

        $response->assertSessionHasErrors(['enrollment' => 'You are already enrolled in Laravel From Scratch.']);
        $this->assertSame('approve', $this->enrollmentStatus($student->id, $course->id));
        $this->assertDatabaseCount('course_student', 1);
    }

    public function test_a_repeat_request_answers_the_script_with_the_reason(): void
    {
        $course = Course::factory()->create();
        $student = Student::factory()->create(['email' => 'mona@example.com']);
        $student->courses()->attach($course->id, ['status' => 'pending']);

        $this->postJson(route('front.message.enroll'), [
            'form_token' => $this->enrolFormToken(),
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
            'course_id' => $course->id,
        ])
            ->assertStatus(422)
            ->assertJsonPath('ok', false)
            ->assertJsonStructure(['message', 'errors' => ['enrollment']]);
    }

    public function test_the_database_refuses_a_second_row_for_the_same_student_and_course(): void
    {
        $course = Course::factory()->create();
        $student = Student::factory()->create();
        $student->courses()->attach($course->id);

        $this->expectException(\Illuminate\Database\QueryException::class);

        DB::table('course_student')->insert([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'pending',
        ]);
    }
}
