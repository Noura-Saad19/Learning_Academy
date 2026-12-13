<?php

namespace Tests\Feature;

use App\Mail\EnrollmentDecision;
use App\Mail\EnrollmentSubmitted;
use App\Mail\NewEnrollmentRequest;
use App\Models\Admin;
use App\Models\Course;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EnrolmentEmailsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_asking_for_a_place_emails_the_student_and_every_admin(): void
    {
        Mail::fake();

        $first = Admin::factory()->create(['email' => 'first-admin@learningacademy.test']);
        $second = Admin::factory()->create(['email' => 'second-admin@learningacademy.test']);
        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $student = Student::factory()->create([
            'email' => 'mona@example.com',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($student, 'student')
            ->post(route('student.enrollments.request', $course->id));

        Mail::assertSent(EnrollmentSubmitted::class, function ($mail) use ($course) {
            return $mail->hasTo('mona@example.com') && $mail->course->is($course);
        });

        Mail::assertSent(NewEnrollmentRequest::class, 2);
        Mail::assertSent(NewEnrollmentRequest::class, function ($mail) use ($first) {
            return $mail->hasTo($first->email);
        });
        Mail::assertSent(NewEnrollmentRequest::class, function ($mail) use ($second) {
            return $mail->hasTo($second->email);
        });
    }

    public function test_a_request_that_cannot_be_made_sends_nothing(): void
    {
        Mail::fake();
        Admin::factory()->create();

        $course = Course::factory()->create();
        $course->archive();
        $student = Student::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($student, 'student')
            ->post(route('student.enrollments.request', $course->id));

        Mail::assertNothingSent();
    }

    public function test_approving_a_request_emails_the_student(): void
    {
        Mail::fake();
        $this->signInAsAdmin();

        $course = Course::factory()->create(['name' => 'Advanced PHP']);
        $student = Student::factory()->create(['email' => 'mona@example.com']);
        $student->courses()->attach($course->id, ['status' => 'pending']);

        $this->post(route('admin.students.approveCourses', [$student->id, $course->id]));

        Mail::assertSent(EnrollmentDecision::class, function ($mail) use ($course) {
            return $mail->hasTo('mona@example.com')
                && $mail->status === 'approve'
                && $mail->course->is($course);
        });
    }

    public function test_rejecting_a_request_emails_the_student(): void
    {
        Mail::fake();
        $this->signInAsAdmin();

        $course = Course::factory()->create(['name' => 'Advanced PHP']);
        $student = Student::factory()->create(['email' => 'mona@example.com']);
        $student->courses()->attach($course->id, ['status' => 'pending']);

        $this->post(route('admin.students.rejectCourses', [$student->id, $course->id]), ['rejection_reason' => 'payment_window']);

        Mail::assertSent(EnrollmentDecision::class, function ($mail) {
            return $mail->hasTo('mona@example.com') && $mail->status === 'reject';
        });
    }

    public function test_deciding_twice_only_emails_the_student_once(): void
    {
        Mail::fake();
        $this->signInAsAdmin();

        $course = Course::factory()->create();
        $student = Student::factory()->create();
        $student->courses()->attach($course->id, ['status' => 'pending']);

        $this->post(route('admin.students.approveCourses', [$student->id, $course->id]));
        $this->post(route('admin.students.approveCourses', [$student->id, $course->id]));

        Mail::assertSent(EnrollmentDecision::class, 1);
    }

    public function test_a_decision_on_a_request_that_is_not_there_sends_nothing(): void
    {
        Mail::fake();
        $this->signInAsAdmin();

        $course = Course::factory()->create();
        $student = Student::factory()->create();

        $this->post(route('admin.students.approveCourses', [$student->id, $course->id]));

        Mail::assertNothingSent();
    }

    public function test_the_emails_go_through_the_configured_mailer(): void
    {
        // Nothing in the code names a mailer: sending follows mail.default, so
        // switching between log and smtp is configuration only.
        config(['mail.default' => 'array']);

        $course = Course::factory()->create();
        $student = Student::factory()->create();

        Mail::to('mona@example.com')->send(new EnrollmentSubmitted($student, $course));

        $messages = Mail::mailer('array')->getSwiftMailer()->getTransport()->messages();

        $this->assertCount(1, $messages);
        $this->assertArrayHasKey('mona@example.com', $messages->first()->getTo());
    }

    public function test_the_emails_render_the_student_and_the_course(): void
    {
        $course = Course::factory()->create(['name' => 'Laravel From Scratch', 'price' => 2300]);
        $student = Student::factory()->create(['name' => 'Mona Ibrahim', 'email' => 'mona@example.com']);

        $this->assertStringContainsString('Laravel From Scratch', (new EnrollmentSubmitted($student, $course))->render());
        $this->assertStringContainsString('Mona Ibrahim', (new EnrollmentSubmitted($student, $course))->render());

        $this->assertStringContainsString('mona@example.com', (new NewEnrollmentRequest($student, $course))->render());

        $approved = (new EnrollmentDecision($student, $course, 'approve'))->render();
        $this->assertStringContainsString('is approved', $approved);

        $rejected = (new EnrollmentDecision($student, $course, 'reject'))->render();
        $this->assertStringContainsString('was not approved', $rejected);
    }
}
