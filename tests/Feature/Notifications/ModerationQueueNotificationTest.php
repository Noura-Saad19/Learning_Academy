<?php

namespace Tests\Feature\Notifications;

use App\Models\Admin;
use App\Models\Course;
use App\Models\Review;
use App\Models\Student;
use App\Models\Trainer;
use App\Notifications\ReviewAwaitingModeration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * A review waiting for moderation reaches the people who moderate it.
 *
 * A review is invisible until an admin publishes it, so the queue filling up
 * silently was the one event in the academy that nobody was told about. These
 * tests read the rows that were written: every admin, one each, and nobody else.
 */
class ModerationQueueNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();

        // The receipt the student gets for their request is a mail, not a
        // notice, so faking mail keeps this test about the bell alone.
        Mail::fake();
    }

    public function test_a_submitted_review_puts_a_row_in_every_admins_bell(): void
    {
        $first = Admin::factory()->create();
        $second = Admin::factory()->create();
        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $student = $this->approvedStudent($course);

        $this->actingAs($student, 'student')
            ->post(route('student.reviews.store', $course->id), [
                'rating' => 4,
                'body' => 'The sessions were clear and the exercises were useful.',
            ])
            ->assertRedirect(route('student.enrollments'));

        foreach ([$first, $second] as $admin) {
            $this->assertSame(1, $admin->notifications()->count());

            $row = $admin->notifications()->first();
            $this->assertSame(ReviewAwaitingModeration::class, $row->type);
            $this->assertSame('review_awaiting_moderation', $row->data['kind']);
            $this->assertStringContainsString($course->name, $row->data['title']);
            $this->assertStringContainsString($student->name, $row->data['body']);
            $this->assertSame(route('admin.reviews.index'), $row->data['url']);
            $this->assertNull($row->read_at);
        }
    }

    public function test_the_review_itself_lands_in_the_pending_queue(): void
    {
        $admin = Admin::factory()->create();
        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $student = $this->approvedStudent($course);

        $this->actingAs($student, 'student')
            ->post(route('student.reviews.store', $course->id), ['rating' => 5, 'body' => 'Excellent course.']);

        $this->assertSame(Review::PENDING, Review::first()->status);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.reviews.index'))
            ->assertOk()
            ->assertSee('Excellent course.');
    }

    public function test_the_student_and_the_trainer_are_not_told_about_their_own_review(): void
    {
        $trainer = Trainer::factory()->create();
        $course = Course::factory()->for($trainer)->create(['name' => 'Laravel From Scratch']);
        $student = $this->approvedStudent($course);

        $this->actingAs($student, 'student')
            ->post(route('student.reviews.store', $course->id), ['rating' => 5, 'body' => 'Excellent course.']);

        $this->assertSame(0, $student->notifications()->count());
        $this->assertSame(0, $trainer->notifications()->count());
    }

    public function test_the_admins_bell_counts_the_review_that_arrived(): void
    {
        $admin = Admin::factory()->create();
        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $student = $this->approvedStudent($course);

        $this->actingAs($admin, 'admin');
        $before = $this->get(route('admin.home'))->assertOk()->getContent();
        $this->assertStringNotContainsString('notification-bell__count', $before);

        $this->actingAs($student, 'student')
            ->post(route('student.reviews.store', $course->id), ['rating' => 3, 'body' => 'It was fine.']);

        \Illuminate\Support\Facades\Auth::forgetGuards();

        $after = $this->actingAs($admin, 'admin')->get(route('admin.home'))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/notification-bell__count[^>]*>1</', $after);
    }

    public function test_an_edited_review_is_announced_again_because_it_waits_again(): void
    {
        $admin = Admin::factory()->create();
        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $student = $this->approvedStudent($course);

        $this->actingAs($student, 'student')
            ->post(route('student.reviews.store', $course->id), ['rating' => 2, 'body' => 'Not what I expected.']);

        $this->actingAs($student, 'student')
            ->post(route('student.reviews.store', $course->id), ['rating' => 4, 'body' => 'Better on the second half.']);

        // One review, two arrivals at the queue: the admin has to read the new
        // words, and the review went back to pending to be read.
        $this->assertSame(1, Review::count());
        $this->assertSame(Review::PENDING, Review::first()->status);
        $this->assertSame(2, $admin->notifications()->count());
    }

    public function test_a_student_without_an_approved_place_cannot_reach_the_queue(): void
    {
        $admin = Admin::factory()->create();
        $course = Course::factory()->create();
        $student = Student::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($student, 'student')
            ->post(route('student.reviews.store', $course->id), ['rating' => 5, 'body' => 'A review nobody earned.'])
            ->assertForbidden();

        $this->assertSame(0, Review::count());
        $this->assertSame(0, $admin->notifications()->count());
    }

    public function test_the_notice_is_written_in_the_language_each_admin_chose(): void
    {
        $arabic = Admin::factory()->create(['locale' => 'ar']);
        $english = Admin::factory()->create(['locale' => 'en']);
        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $student = $this->approvedStudent($course);

        $this->actingAs($student, 'student')
            ->post(route('student.reviews.store', $course->id), ['rating' => 5, 'body' => 'Excellent course.']);

        $this->assertSame(
            __('notifications.review_awaiting_moderation.title', ['course' => $course->name], 'ar'),
            $arabic->notifications()->first()->data['title']
        );
        $this->assertSame(
            __('notifications.review_awaiting_moderation.title', ['course' => $course->name], 'en'),
            $english->notifications()->first()->data['title']
        );
    }

    /**
     * A student who may review this course, because it is approved on their
     * record.
     */
    private function approvedStudent(Course $course): Student
    {
        $student = Student::factory()->create(['name' => 'Mona Ibrahim', 'email_verified_at' => now()]);
        $student->courses()->attach($course->id, ['status' => 'approve']);

        return $student;
    }
}
