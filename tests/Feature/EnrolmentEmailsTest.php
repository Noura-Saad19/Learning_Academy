<?php

namespace Tests\Feature;

use App\Mail\EnrollmentSubmitted;
use App\Models\Admin;
use App\Models\Course;
use App\Models\Student;
use App\Models\Trainer;
use App\Notifications\EnrollmentDecided;
use App\Notifications\EnrollmentRequested;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * What leaves the server when a place is asked for, and when it is answered.
 *
 * One event, one email. A request sends the student a copy of what they asked
 * for (a Mailable on the queue) and tells the course's trainer and every admin
 * through one notification whose mail channel carries the same news. A decision
 * reaches the student the same way. These tests are about who is told and
 * through which channels; the words themselves are rendered in the last test.
 */
class EnrolmentEmailsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_asking_for_a_place_queues_the_students_copy_and_notifies_the_trainer_and_every_admin(): void
    {
        Mail::fake();
        Notification::fake();

        $first = Admin::factory()->create(['email' => 'first-admin@learningacademy.test']);
        $second = Admin::factory()->create(['email' => 'second-admin@learningacademy.test']);
        $trainer = Trainer::factory()->create();
        $course = Course::factory()->for($trainer)->create(['name' => 'Laravel From Scratch']);
        $student = Student::factory()->create([
            'email' => 'mona@example.com',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($student, 'student')
            ->post(route('student.enrollments.request', $course->id));

        Mail::assertSent(EnrollmentSubmitted::class, function ($mail) use ($course) {
            return $mail->hasTo('mona@example.com') && $mail->course->is($course);
        });

        Notification::assertSentTo($trainer, EnrollmentRequested::class, function ($notification, $channels) use ($course) {
            return $channels === ['database', 'mail'] && $notification->course->is($course);
        });
        Notification::assertSentTo([$first, $second], EnrollmentRequested::class);
        Notification::assertSentToTimes($trainer, EnrollmentRequested::class, 1);
    }

    public function test_a_request_that_cannot_be_made_sends_nothing(): void
    {
        Mail::fake();
        Notification::fake();
        Admin::factory()->create();

        $course = Course::factory()->create();
        $course->archive();
        $student = Student::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($student, 'student')
            ->post(route('student.enrollments.request', $course->id));

        Mail::assertNothingQueued();
        Notification::assertNothingSent();
    }

    public function test_approving_a_request_notifies_the_student(): void
    {
        Mail::fake();
        Notification::fake();
        $this->signInAsAdmin();

        $course = Course::factory()->create(['name' => 'Advanced PHP']);
        $student = Student::factory()->create(['email' => 'mona@example.com']);
        $student->courses()->attach($course->id, ['status' => 'pending']);

        $this->post(route('admin.students.approveCourses', [$student->id, $course->id]));

        Notification::assertSentTo($student, EnrollmentDecided::class, function ($notification, $channels) use ($course) {
            return $channels === ['database', 'mail']
                && $notification->status === 'approve'
                && $notification->course->is($course);
        });
    }

    public function test_rejecting_a_request_notifies_the_student(): void
    {
        Mail::fake();
        Notification::fake();
        $this->signInAsAdmin();

        $course = Course::factory()->create(['name' => 'Advanced PHP']);
        $student = Student::factory()->create(['email' => 'mona@example.com']);
        $student->courses()->attach($course->id, ['status' => 'pending']);

        $this->post(route('admin.students.rejectCourses', [$student->id, $course->id]), ['rejection_reason' => '1']);

        Notification::assertSentTo($student, EnrollmentDecided::class, function ($notification) {
            return $notification->status === 'reject';
        });
    }

    public function test_deciding_twice_only_notifies_the_student_once(): void
    {
        Mail::fake();
        Notification::fake();
        $this->signInAsAdmin();

        $course = Course::factory()->create();
        $student = Student::factory()->create();
        $student->courses()->attach($course->id, ['status' => 'pending']);

        $this->post(route('admin.students.approveCourses', [$student->id, $course->id]));
        $this->post(route('admin.students.approveCourses', [$student->id, $course->id]));

        Notification::assertSentToTimes($student, EnrollmentDecided::class, 1);
    }

    public function test_a_decision_on_a_request_that_is_not_there_sends_nothing(): void
    {
        Mail::fake();
        Notification::fake();
        $this->signInAsAdmin();

        $course = Course::factory()->create();
        $student = Student::factory()->create();

        $this->post(route('admin.students.approveCourses', [$student->id, $course->id]));

        Mail::assertNothingQueued();
        Notification::assertNothingSent();
    }

    public function test_the_emails_go_through_the_configured_mailer(): void
    {
        // Nothing in the code names a mailer: sending follows mail.default, so
        // switching between log and smtp is configuration only.
        config(['mail.default' => 'array']);

        $course = Course::factory()->create();
        $student = Student::factory()->create();

        Mail::to('mona@example.com')->queue(new EnrollmentSubmitted($student, $course));

        // Symfony's message since Laravel 9 dropped SwiftMailer; the array
        // transport keeps what was sent, and the address lives on the envelope.
        $messages = Mail::mailer('array')->getSymfonyTransport()->messages();

        $this->assertCount(1, $messages);
        $recipients = [];
        foreach ($messages->first()->getOriginalMessage()->getTo() as $address) {
            $recipients[] = $address->getAddress();
        }
        $this->assertContains('mona@example.com', $recipients);
    }

    public function test_the_notices_render_the_student_and_the_course(): void
    {
        $course = Course::factory()->create(['name' => 'Laravel From Scratch', 'price' => 2300]);
        $student = Student::factory()->create(['name' => 'Mona Ibrahim', 'email' => 'mona@example.com']);

        $submitted = (new EnrollmentSubmitted($student, $course))->render();
        $this->assertStringContainsString('Laravel From Scratch', $submitted);
        $this->assertStringContainsString('Mona Ibrahim', $submitted);

        $requested = (new EnrollmentRequested($student, $course))->toMail($student);
        $this->assertSame('emails.notifications.enrollment-requested', $requested->view);
        $this->assertStringContainsString(
            'mona@example.com',
            view($requested->view, $requested->viewData)->render()
        );

        $approved = (new EnrollmentDecided($student, $course, 'approve'))->toMail($student);
        $this->assertStringContainsString('is approved', view($approved->view, $approved->viewData)->render());

        $rejected = (new EnrollmentDecided($student, $course, 'reject'))->toMail($student);
        $this->assertStringContainsString('was not approved', view($rejected->view, $rejected->viewData)->render());
    }
}
