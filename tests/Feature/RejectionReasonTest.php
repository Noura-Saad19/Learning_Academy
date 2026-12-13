<?php

namespace Tests\Feature;

use App\Notifications\EnrollmentDecided;
use App\Models\Course;
use App\Models\RejectionReason;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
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
        Notification::fake();
        $this->signInAsAdmin();

        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $student = Student::factory()->create(['email_verified_at' => now()]);
        $this->enrol($course, $student, 'pending');

        $this->post(route('admin.students.rejectCourses', [$student->id, $course->id]), [
            'rejection_reason' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('course_student', [
            'student_id' => $student->id, 'course_id' => $course->id, 'rejection_reason_id' => 1,
            'rejection_reason_en' => 'The payment was not made within the given time',
        ]);

        $this->actingAs($student, 'student')
            ->get(route('student.enrollments'))
            ->assertOk()
            ->assertSee(__('rejection.why'))
            ->assertSee('The payment was not made within the given time');
    }

    public function test_rejecting_with_a_written_reason_stores_the_sentence(): void
    {
        Mail::fake();
        Notification::fake();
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
        Notification::fake();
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
        Notification::fake();
        $this->signInAsAdmin();

        $course = Course::factory()->create();
        $student = Student::factory()->create(['email_verified_at' => now()]);
        $this->enrol($course, $student, 'pending');

        $this->post(route('admin.students.rejectCourses', [$student->id, $course->id]), [
            'rejection_reason' => '2',
        ]);

        $this->assertSame('reject', $this->storedStatus($course, $student));

        // Incoming reason data on an approval is ignored.
        $this->post(route('admin.students.approveCourses', [$student->id, $course->id]), [
            'rejection_reason' => '3',
        ])->assertRedirect();

        $this->assertDatabaseHas('course_student', [
            'student_id' => $student->id, 'course_id' => $course->id, 'status' => 'approve',
            'rejection_reason' => null, 'rejection_reason_id' => null,
            'rejection_reason_en' => null, 'rejection_reason_ar' => null,
        ]);

        $this->actingAs($student, 'student')
            ->get(route('student.enrollments'))
            ->assertOk()
            ->assertDontSee(__('rejection.why'));
    }

    public function test_an_approval_never_writes_a_reason(): void
    {
        Mail::fake();
        Notification::fake();
        $this->signInAsAdmin();

        $course = Course::factory()->create();
        $student = Student::factory()->create();
        $this->enrol($course, $student, 'pending');

        $this->post(route('admin.students.approveCourses', [$student->id, $course->id]), [
            'rejection_reason' => '1',
        ]);

        $this->assertNull($this->storedReason($course, $student));
    }

    public function test_the_decision_email_carries_the_reason(): void
    {
        Mail::fake();
        Notification::fake();
        $this->signInAsAdmin();

        $course = Course::factory()->create(['name' => 'Advanced PHP']);
        $student = Student::factory()->create(['email' => 'mona@example.com']);
        $this->enrol($course, $student, 'pending');

        $this->post(route('admin.students.rejectCourses', [$student->id, $course->id]), [
            'rejection_reason' => '3',
        ]);

        Notification::assertSentTo($student, EnrollmentDecided::class, function ($notification) {
            return $notification->reason === 'The course is full';
        });
    }

    public function test_the_rejection_email_prints_the_reason_and_the_approval_does_not(): void
    {
        $course = Course::factory()->create(['name' => 'Advanced PHP']);
        $student = Student::factory()->create(['email' => 'mona@example.com']);

        $rejected = (new EnrollmentDecided($student, $course, 'reject', 'The course is full'))->toMail($student)->render();

        $this->assertStringContainsString('The course is full', $rejected);
        $this->assertStringContainsString(__('emails.decision.rejected_before'), $rejected);

        $withoutReason = (new EnrollmentDecided($student, $course, 'reject'))->toMail($student)->render();

        $this->assertStringNotContainsString(__('emails.decision.reason', ['reason' => '']), $withoutReason);

        $approved = (new EnrollmentDecided($student, $course, 'approve', 'The course is full'))->toMail($student)->render();

        $this->assertStringNotContainsString('The course is full', $approved);
    }

    public function test_the_student_reads_the_reason_in_their_own_language(): void
    {
        $this->signInAsAdmin();

        $course = Course::factory()->create();
        $student = Student::factory()->create(['locale' => 'ar', 'email_verified_at' => now()]);
        $this->enrol($course, $student, 'pending');

        // Both languages are captured at decision time.
        $this->post(route('admin.students.rejectCourses', [$student->id, $course->id]), [
            'rejection_reason' => '2',
        ]);

        $this->post(route('admin.reasons.update', 2), ['text_en' => 'New English wording', 'text_ar' => 'نص جديد']);
        $this->post(route('admin.reasons.delete', 2));
        $this->assertSoftDeleted('rejection_reasons', ['id' => 2]);

        $other = Student::factory()->create();
        $this->enrol($course, $other, 'pending');
        $this->post(route('admin.students.rejectCourses', [$other->id, $course->id]), ['rejection_reason' => '2'])
            ->assertSessionHasErrors('rejection_reason');
        $this->assertSame('pending', $this->storedStatus($course, $other));

        $this->actingAs($student, 'student')
            ->get(route('student.enrollments'))
            ->assertOk()
            ->assertSee('بيانات الطلب غير مكتملة')
            ->assertDontSee('نص جديد');

        // The mail is written in the student's language too, not the admin's.
        $mail = (new EnrollmentDecided($student, $course, 'reject', 'بيانات الطلب غير مكتملة'))->toMail($student);

        $this->assertStringContainsString('بيانات الطلب غير مكتملة', $mail->render());
    }

    public function test_a_trainer_can_report_once_and_only_the_admin_sees_the_report(): void
    {
        Mail::fake();
        Notification::fake();
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $student = Student::factory()->create(['email_verified_at' => now()]);
        $this->enrol($course, $student, 'pending');
        $this->signInAsTrainer($trainer);
        $url = route('trainer.requests.report', [$course->id, $student->id]);

        $this->post($url, ['rejection_reason' => 'other', 'report_note' => 'Private note'])
            ->assertSessionHasErrors('rejection_reason');
        $this->post($url, ['rejection_reason' => '1'])->assertSessionHasErrors('report_note');
        $this->post($url, [
            'decision' => 'reject', // Extra fields do not turn a report into a decision.
            'rejection_reason' => 'other',
            'rejection_reason_other' => 'Check the next intake.',
            'report_note' => 'Private note for admin.',
        ])->assertRedirect('/trainer#requests')->assertSessionHas('status', 'Report sent to the administration.');
        $this->post($url, ['rejection_reason' => '1', 'report_note' => 'Changed note'])
            ->assertSessionHas('status', 'This request has already been reported.');

        $this->assertDatabaseHas('course_student', [
            'course_id' => $course->id, 'student_id' => $student->id, 'status' => 'pending',
            'reported_by_trainer_id' => $trainer->id, 'reported_by_trainer_name' => $trainer->name,
            'report_reason_text' => 'Check the next intake.', 'report_note' => 'Private note for admin.',
        ]);
        $this->assertNotNull(DB::table('course_student')->where('student_id', $student->id)->value('reported_at'));
        Mail::assertNothingSent();

        $this->signInAsAdmin();
        $this->get(route('admin.requests.index'))->assertOk()
            ->assertSee('Trainer report')->assertSee($trainer->name)
            ->assertSee('Check the next intake.')->assertSee('Private note for admin.');
        $this->post(route('admin.students.rejectCourses', [$student->id, $course->id]), ['rejection_reason' => '1']);
        Notification::assertSentTo($student, EnrollmentDecided::class);
        $this->actingAs($student, 'student')->get(route('student.enrollments'))->assertOk()
            ->assertSee('The payment was not made within the given time')
            ->assertDontSee('Check the next intake.')->assertDontSee('Private note for admin.');
    }

    public function test_the_trainer_and_admin_use_the_updated_list_and_a_report_keeps_its_snapshot(): void
    {
        Mail::fake();
        Notification::fake();
        $this->signInAsAdmin();
        $this->post(route('admin.reasons.store'), ['text_en' => 'Please review the dates', 'text_ar' => 'يُرجى مراجعة التواريخ']);
        $reason = RejectionReason::where('text_en', 'Please review the dates')->firstOrFail();
        $this->get(route('admin.requests.index'))->assertOk()->assertSee('Please review the dates');

        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $student = Student::factory()->create();
        $this->enrol($course, $student, 'pending');
        $this->signInAsTrainer($trainer);
        $this->get(route('trainer.dashboard'))->assertOk()->assertSee('Please review the dates');
        $this->post(route('trainer.requests.report', [$course->id, $student->id]), [
            'rejection_reason' => (string) $reason->id, 'report_note' => 'Verify the dates against the schedule.',
        ])->assertSessionHas('status', 'Report sent to the administration.');
        $this->signInAsAdmin();
        $this->post(route('admin.reasons.update', $reason->id), ['text_en' => 'Replacement wording', 'text_ar' => 'عبارة بديلة'])->assertRedirect(route('admin.reasons.index'));
        $this->post(route('admin.reasons.delete', $reason->id))->assertRedirect(route('admin.reasons.index'));

        $this->get(route('admin.requests.index'))->assertOk()->assertSee('Please review the dates')->assertDontSee('Replacement wording');
        $this->assertDatabaseHas('course_student', ['student_id' => $student->id, 'status' => 'pending', 'report_reason_ar' => 'يُرجى مراجعة التواريخ']);
        Mail::assertNothingSent();
    }

    public function test_a_long_written_reason_is_refused_without_truncating_it(): void
    {
        Mail::fake();
        Notification::fake();
        $this->signInAsAdmin();

        $course = Course::factory()->create();
        $student = Student::factory()->create();
        $this->enrol($course, $student, 'pending');

        $this->post(route('admin.students.rejectCourses', [$student->id, $course->id]), [
            'rejection_reason' => 'other',
            'rejection_reason_other' => str_repeat('a', 400),
        ])->assertSessionHasErrors('rejection_reason');

        $this->assertSame('pending', $this->storedStatus($course, $student));
        Mail::assertNothingSent();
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
