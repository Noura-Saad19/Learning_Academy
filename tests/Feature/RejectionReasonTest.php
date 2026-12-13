<?php

namespace Tests\Feature;

use App\Mail\EnrollmentDecision;
use App\Models\Course;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Why a request was refused.
 *
 * The reason is given when the decision is taken, kept on the enrolment, read
 * by the student on their own page, and carried by the mail that tells them.
 * An approval never carries one, so reversing a rejection clears it.
 */
class RejectionReasonTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'midnight-academy-472';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_rejecting_with_a_reason_from_the_list_stores_it_and_shows_it_to_the_student(): void
    {
        Mail::fake();
        $this->signInAsAdmin();

        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $student = Student::factory()->create(['email_verified_at' => now()]);
        $this->enrol($course, $student, 'pending');

        $this->post(route('admin.students.rejectCourses', [$student->id, $course->id]), [
            'rejection_reason' => 'payment_window',
        ])->assertRedirect();

        $this->assertSame('payment_window', $this->storedReason($course, $student));

        $this->actingAs($student, 'student')
            ->get(route('student.enrollments'))
            ->assertOk()
            ->assertSee(__('rejection.why'))
            ->assertSee('The payment was not made within the given time');
    }

    public function test_rejecting_with_a_written_reason_stores_the_sentence(): void
    {
        Mail::fake();
        $this->signInAsAdmin();

        $course = Course::factory()->create();
        $student = Student::factory()->create(['email_verified_at' => now()]);
        $this->enrol($course, $student, 'pending');

        $this->post(route('admin.students.rejectCourses', [$student->id, $course->id]), [
            'rejection_reason' => 'other',
            'rejection_reason_other' => '  The applicant asked us to move them to the March group.  ',
        ])->assertRedirect();

        $this->assertSame(
            'The applicant asked us to move them to the March group.',
            $this->storedReason($course, $student)
        );

        $this->actingAs($student, 'student')
            ->get(route('student.enrollments'))
            ->assertSee('The applicant asked us to move them to the March group.');
    }

    public function test_a_rejection_without_a_reason_is_refused_and_nothing_is_recorded(): void
    {
        Mail::fake();
        $this->signInAsAdmin();

        $course = Course::factory()->create();
        $student = Student::factory()->create(['email_verified_at' => now()]);
        $this->enrol($course, $student, 'pending');

        // No reason at all.
        $this->from(route('admin.requests.index'))
            ->post(route('admin.students.rejectCourses', [$student->id, $course->id]))
            ->assertRedirect(route('admin.requests.index'))
            ->assertSessionHasErrors('rejection_reason');

        // "another reason" with an empty box is still no reason at all.
        $this->from(route('admin.requests.index'))
            ->post(route('admin.students.rejectCourses', [$student->id, $course->id]), [
                'rejection_reason' => 'other',
                'rejection_reason_other' => '   ',
            ])
            ->assertRedirect(route('admin.requests.index'))
            ->assertSessionHasErrors('rejection_reason');

        $this->assertSame('pending', $this->storedStatus($course, $student));
        $this->assertNull($this->storedReason($course, $student));
        Mail::assertNothingSent();
    }

    public function test_a_rejection_recorded_before_the_reason_was_asked_for_still_renders(): void
    {
        $course = Course::factory()->create();
        $student = Student::factory()->create(['email_verified_at' => now()]);
        $this->enrol($course, $student, 'reject');

        // Rows refused before this column existed carry no reason; the page
        // says so plainly instead of showing an empty box.
        $this->actingAs($student, 'student')
            ->get(route('student.enrollments'))
            ->assertOk()
            ->assertSee(__('rejection.why'))
            ->assertSee(__('rejection.no_reason'));
    }

    public function test_approving_a_rejected_request_clears_the_reason_it_had(): void
    {
        Mail::fake();
        $this->signInAsAdmin();

        $course = Course::factory()->create();
        $student = Student::factory()->create(['email_verified_at' => now()]);
        $this->enrol($course, $student, 'pending');

        $this->post(route('admin.students.rejectCourses', [$student->id, $course->id]), [
            'rejection_reason' => 'incomplete_details',
        ]);

        $this->assertSame('incomplete_details', $this->storedReason($course, $student));

        // The approval posts a reason of its own kind: it is not one of the
        // picker's answers, and an approved row must not keep one.
        $this->post(route('admin.students.approveCourses', [$student->id, $course->id]), [
            'rejection_reason' => 'course_full',
        ])->assertRedirect();

        $this->assertNull($this->storedReason($course, $student));

        $this->actingAs($student, 'student')
            ->get(route('student.enrollments'))
            ->assertOk()
            ->assertDontSee(__('rejection.why'));
    }

    public function test_an_approval_never_writes_a_reason(): void
    {
        Mail::fake();
        $this->signInAsAdmin();

        $course = Course::factory()->create();
        $student = Student::factory()->create();
        $this->enrol($course, $student, 'pending');

        $this->post(route('admin.students.approveCourses', [$student->id, $course->id]), [
            'rejection_reason' => 'payment_window',
        ]);

        $this->assertNull($this->storedReason($course, $student));
    }

    public function test_the_decision_email_carries_the_reason(): void
    {
        Mail::fake();
        $this->signInAsAdmin();

        $course = Course::factory()->create(['name' => 'Advanced PHP']);
        $student = Student::factory()->create(['email' => 'mona@example.com']);
        $this->enrol($course, $student, 'pending');

        $this->post(route('admin.students.rejectCourses', [$student->id, $course->id]), [
            'rejection_reason' => 'course_full',
        ]);

        Mail::assertSent(EnrollmentDecision::class, function (EnrollmentDecision $mail) {
            return $mail->hasTo('mona@example.com') && $mail->reason === 'course_full';
        });
    }

    public function test_the_rejection_email_prints_the_reason_and_the_approval_does_not(): void
    {
        $course = Course::factory()->create(['name' => 'Advanced PHP']);
        $student = Student::factory()->create(['email' => 'mona@example.com']);

        $rejected = (new EnrollmentDecision($student, $course, 'reject', 'course_full'))->render();

        $this->assertStringContainsString('The course is full', $rejected);
        $this->assertStringContainsString(__('emails.decision.rejected_before'), $rejected);

        $withoutReason = (new EnrollmentDecision($student, $course, 'reject'))->render();

        $this->assertStringNotContainsString(__('emails.decision.reason', ['reason' => 'x']), $withoutReason);

        $approved = (new EnrollmentDecision($student, $course, 'approve', 'course_full'))->render();

        $this->assertStringNotContainsString('The course is full', $approved);
    }

    public function test_the_student_reads_the_reason_in_their_own_language(): void
    {
        $this->signInAsAdmin();

        $course = Course::factory()->create();
        $student = Student::factory()->create(['locale' => 'ar', 'email_verified_at' => now()]);
        $this->enrol($course, $student, 'pending');

        // The admin answers in English; the reason is stored as its key, so the
        // Arabic student reads the Arabic sentence.
        $this->post(route('admin.students.rejectCourses', [$student->id, $course->id]), [
            'rejection_reason' => 'incomplete_details',
        ]);

        $this->actingAs($student, 'student')
            ->get(route('student.enrollments'))
            ->assertOk()
            ->assertSee('بيانات الطلب غير مكتملة');

        // The mail is written in the student's language too, not the admin's.
        $mail = new EnrollmentDecision($student, $course, 'reject', 'incomplete_details');

        $this->assertStringContainsString('بيانات الطلب غير مكتملة', $mail->render());
    }

    public function test_a_trainer_records_the_reason_on_their_own_course(): void
    {
        Mail::fake();
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $student = Student::factory()->create();
        $this->enrol($course, $student, 'pending');
        $this->signInAsTrainer($trainer);

        $this->post(route('trainer.requests.decide', ['course' => $course->id, 'student' => $student->id]), [
            'decision' => 'reject',
            'rejection_reason' => 'other',
            'rejection_reason_other' => 'The group is full for this intake.',
        ])->assertRedirect();

        $this->assertSame('The group is full for this intake.', $this->storedReason($course, $student));
    }

    public function test_a_trainer_rejection_without_a_reason_is_refused(): void
    {
        Mail::fake();
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $student = Student::factory()->create();
        $this->enrol($course, $student, 'pending');
        $this->signInAsTrainer($trainer);

        $this->post(route('trainer.requests.decide', ['course' => $course->id, 'student' => $student->id]), [
            'decision' => 'reject',
        ])->assertRedirect('/trainer#requests')->assertSessionHasErrors('rejection_reason');

        $this->assertSame('pending', $this->storedStatus($course, $student));
        $this->assertNull($this->storedReason($course, $student));
        Mail::assertNothingSent();
    }

    public function test_a_long_written_reason_is_cut_to_what_the_column_holds(): void
    {
        Mail::fake();
        $this->signInAsAdmin();

        $course = Course::factory()->create();
        $student = Student::factory()->create();
        $this->enrol($course, $student, 'pending');

        $this->post(route('admin.students.rejectCourses', [$student->id, $course->id]), [
            'rejection_reason' => 'other',
            'rejection_reason_other' => str_repeat('a', 400),
        ]);

        $stored = $this->storedReason($course, $student);

        $this->assertIsString($stored);
        $this->assertSame(255, mb_strlen($stored));
    }

    private function enrol(Course $course, Student $student, string $status): void
    {
        DB::table('course_student')->insert([
            'course_id' => $course->id,
            'student_id' => $student->id,
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function storedStatus(Course $course, Student $student): ?string
    {
        return DB::table('course_student')
            ->where('course_id', $course->id)
            ->where('student_id', $student->id)
            ->value('status');
    }

    private function storedReason(Course $course, Student $student): ?string
    {
        return DB::table('course_student')
            ->where('course_id', $course->id)
            ->where('student_id', $student->id)
            ->value('rejection_reason');
    }

    private function trainer(): Trainer
    {
        $trainer = Trainer::factory()->create();
        $trainer->email = 'trainer'.$trainer->id.'@example.test';
        $trainer->password = Hash::make(self::PASSWORD);
        $trainer->save();

        return $trainer;
    }

    private function signInAsTrainer(Trainer $trainer): void
    {
        Auth::forgetGuards();
        $this->post('/trainer/login', ['email' => $trainer->email, 'password' => self::PASSWORD])->assertRedirect('/trainer');
    }
}
