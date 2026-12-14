<?php

namespace Tests\Feature\Notifications;

use App\Models\Admin;
use App\Models\Course;
use App\Models\Review;
use App\Models\Student;
use App\Models\Trainer;
use App\Models\TrainerPermission;
use App\Notifications\EnrollmentDecided;
use App\Notifications\EnrollmentRemoved;
use App\Notifications\EnrollmentRequested;
use App\Notifications\ReviewPublished;
use App\Notifications\ReviewRejected;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Who is told what, for each event that concerns another person.
 *
 * Every assertion here reads the row that was written, not the intent behind it:
 * the recipients, the class that wrote it, and the shape the bell reads. The
 * queue runs inside the request in this suite, so a notification that is
 * dispatched has also been written by the time the response comes back.
 */
class EnrollmentNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private const TRAINER_PASSWORD = 'midnight-academy-472';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_a_request_puts_a_row_in_the_trainers_bell_and_in_every_admins(): void
    {
        $admin = Admin::factory()->create();
        $trainer = Trainer::factory()->create(['email' => 'trainer@example.com']);
        $course = Course::factory()->for($trainer)->create(['name' => 'Laravel From Scratch']);
        $student = Student::factory()->create(['name' => 'Mona Ibrahim', 'email_verified_at' => now()]);

        $this->actingAs($student, 'student')->post(route('student.enrollments.request', $course->id));

        $this->assertSame(1, $trainer->notifications()->count());
        $this->assertSame(1, $admin->notifications()->count());

        $row = $trainer->notifications()->first();
        $this->assertSame(EnrollmentRequested::class, $row->type);
        $this->assertSame('enrollment_requested', $row->data['kind']);
        $this->assertStringContainsString('Laravel From Scratch', $row->data['title']);
        $this->assertStringContainsString('Mona Ibrahim', $row->data['body']);
        $this->assertSame(route('trainer.courses.show', $course->id), $row->data['url']);
        $this->assertNull($row->read_at);

        // The admin's row leads to the queue every request is listed in, not to
        // a course page the admin does not own.
        $this->assertSame(route('admin.requests.index'), $admin->notifications()->first()->data['url']);
    }

    public function test_a_trainer_who_does_not_teach_the_course_is_not_told(): void
    {
        $teacher = Trainer::factory()->create();
        $other = Trainer::factory()->create();
        $course = Course::factory()->for($teacher)->create();
        $student = Student::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($student, 'student')->post(route('student.enrollments.request', $course->id));

        $this->assertSame(1, $teacher->notifications()->count());
        $this->assertSame(0, $other->notifications()->count());
    }

    public function test_a_decision_puts_one_row_in_the_students_bell(): void
    {
        $trainer = Trainer::factory()->create();
        $course = Course::factory()->for($trainer)->create(['name' => 'Advanced PHP']);
        $student = Student::factory()->create(['name' => 'Mona Ibrahim']);
        $student->courses()->attach($course->id, ['status' => 'pending']);

        $this->signInAsAdmin();
        $this->post(route('admin.students.approveCourses', [$student->id, $course->id]));

        $this->assertSame(1, $student->notifications()->count());

        $row = $student->notifications()->first();
        $this->assertSame(EnrollmentDecided::class, $row->type);
        $this->assertSame('enrollment_approved', $row->data['kind']);
        $this->assertStringContainsString('Advanced PHP', $row->data['title']);
        $this->assertSame(route('student.enrollments'), $row->data['url']);
    }

    public function test_a_refusal_reads_as_a_refusal_in_the_bell(): void
    {
        $course = Course::factory()->create(['name' => 'Advanced PHP']);
        $student = Student::factory()->create();
        $student->courses()->attach($course->id, ['status' => 'pending']);

        $this->signInAsAdmin();

        // A rejection has to say why before it is recorded, so the notice the
        // student reads always carries a reason.
        $this->post(route('admin.students.rejectCourses', [$student->id, $course->id]), [
            'rejection_reason' => '1',
        ]);

        $this->assertSame('enrollment_rejected', $student->notifications()->first()->data['kind']);
    }

    public function test_removing_a_student_tells_the_student_and_the_trainer(): void
    {
        $trainer = Trainer::factory()->create();
        $course = Course::factory()->for($trainer)->create(['name' => 'Laravel Basics']);
        $student = Student::factory()->create(['name' => 'Mona Ibrahim']);
        $student->courses()->attach($course->id, ['status' => 'approve']);

        $admin = Admin::factory()->create(['username' => 'academy-admin']);
        $this->actingAs($admin, 'admin');
        $this->post(route('admin.students.removeCourse', [$student->id, $course->id]));

        $this->assertSame(1, $student->notifications()->count());
        $this->assertSame(1, $trainer->notifications()->count());

        $studentRow = $student->notifications()->first();
        $this->assertSame(EnrollmentRemoved::class, $studentRow->type);
        $this->assertSame('enrollment_removed', $studentRow->data['kind']);
        $this->assertStringContainsString('Laravel Basics', $studentRow->data['title']);
        // The row names who ended it, because the student is owed that.
        $this->assertStringContainsString('academy-admin', $studentRow->data['body']);

        $trainerRow = $trainer->notifications()->first();
        $this->assertStringContainsString('Mona Ibrahim', $trainerRow->data['title']);
        $this->assertSame(route('trainer.courses.show', $course->id), $trainerRow->data['url']);
    }

    public function test_a_trainer_removing_a_student_is_not_told_about_their_own_action(): void
    {
        $trainer = $this->trainer();
        $trainer->grantAbility(TrainerPermission::REMOVE_STUDENT);
        $course = Course::factory()->for($trainer)->create();
        $student = Student::factory()->create();
        $student->courses()->attach($course->id, ['status' => 'approve']);
        $this->signInTrainer($trainer);

        $this->post(route('trainer.courses.remove', [$course->id, $student->id]))
            ->assertRedirect(route('trainer.courses.show', $course->id));

        $this->assertSame(1, $student->notifications()->count());
        $this->assertSame(0, $trainer->notifications()->count());
    }

    /**
     * A trainer who can sign in: the workspace asks for a linked address and a
     * password, so a factory row alone is not enough to reach its pages.
     */
    private function trainer(): Trainer
    {
        $trainer = Trainer::factory()->create();
        $trainer->email = 'trainer'.$trainer->id.'@example.test';
        $trainer->password = Hash::make(self::TRAINER_PASSWORD);
        $trainer->save();

        return $trainer;
    }

    private function signInTrainer(Trainer $trainer): void
    {
        Auth::forgetGuards();
        $this->post('/trainer/login', ['email' => $trainer->email, 'password' => self::TRAINER_PASSWORD])
            ->assertRedirect('/trainer');
    }

    public function test_a_request_the_student_withdraws_tells_nobody(): void
    {
        $trainer = Trainer::factory()->create();
        $course = Course::factory()->for($trainer)->create();
        $student = Student::factory()->create(['email_verified_at' => now()]);
        $student->courses()->attach($course->id, ['status' => 'pending']);

        $this->actingAs($student, 'student')->post(route('student.enrollments.cancel', $course->id));

        $this->assertSame(0, $student->notifications()->count());
        $this->assertSame(0, $trainer->notifications()->count());
    }

    public function test_publishing_a_review_tells_the_student_where_to_read_it(): void
    {
        $course = Course::factory()->create(['name' => 'Laravel Basics']);
        $student = Student::factory()->create();
        $review = Review::factory()->for($student)->for($course)->create();

        $this->signInAsAdmin();
        $this->post(route('admin.reviews.approve', $review->id));

        $this->assertSame(1, $student->notifications()->count());

        $row = $student->notifications()->first();
        $this->assertSame(ReviewPublished::class, $row->type);
        $this->assertSame('review_published', $row->data['kind']);
        $this->assertSame(route('front.show', [$course->category_id, $course->id]), $row->data['url']);
    }

    public function test_rejecting_a_review_points_the_student_back_at_the_form(): void
    {
        $course = Course::factory()->create();
        $student = Student::factory()->create();
        $review = Review::factory()->for($student)->for($course)->create();

        $this->signInAsAdmin();
        $this->post(route('admin.reviews.reject', $review->id), ['rejection_reason' => 'It names a person who is not in the course.']);

        $row = $student->notifications()->first();
        $this->assertSame(ReviewRejected::class, $row->type);
        $this->assertSame('review_rejected', $row->data['kind']);
        $this->assertSame(route('student.reviews.edit', $course->id), $row->data['url']);
    }

    public function test_a_review_that_already_held_the_answer_is_not_announced_twice(): void
    {
        $review = Review::factory()->published()->create();

        $this->signInAsAdmin();
        $this->post(route('admin.reviews.approve', $review->id));

        $this->assertSame(0, $review->student->notifications()->count());
    }
}
