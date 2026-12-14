<?php

namespace Tests\Feature\Admin;

use App\Models\Course;
use App\Models\Review;
use App\Models\Student;
use App\Notifications\ReviewRejected;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Why a review was refused, in the academy's own words.
 *
 * A rejected review is closed to editing, so the reason is the only thing the
 * student can learn from: it is required when the admin refuses a review, it is
 * stored beside the decision, and it reaches the student on their own page and in
 * the notice that tells them.
 */
class ReviewRefusalReasonTest extends TestCase
{
    use RefreshDatabase;

    private const REASON = 'It names a person who is not in the course.';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    private function student(): Student
    {
        return Student::create([
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
            'speciality' => 'Backend',
            'password' => Hash::make('secret-password'),
            'email_verified_at' => now(),
        ]);
    }

    private function pendingReview(): Review
    {
        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);

        return Review::factory()->create([
            'course_id' => $course->id,
            'body' => 'A review the academy is about to refuse.',
        ]);
    }

    public function test_a_refusal_without_a_reason_is_refused_and_the_review_stays_pending(): void
    {
        Notification::fake();

        $review = $this->pendingReview();
        $this->signInAsAdmin();

        $this->from(route('admin.reviews.index'))
            ->post(route('admin.reviews.reject', $review->id))
            ->assertSessionHasErrors('rejection_reason');

        $this->assertSame(Review::PENDING, $review->fresh()->status);
        $this->assertNull($review->fresh()->rejection_reason);
        Notification::assertNothingSent();
    }

    public function test_the_reason_is_stored_with_the_decision(): void
    {
        $review = $this->pendingReview();
        $this->signInAsAdmin();

        $this->from(route('admin.reviews.index'))
            ->post(route('admin.reviews.reject', $review->id), ['rejection_reason' => self::REASON])
            ->assertSessionHasNoErrors();

        $review->refresh();

        $this->assertSame(Review::REJECTED, $review->status);
        $this->assertSame(self::REASON, $review->rejection_reason);
    }

    public function test_a_reason_longer_than_the_column_is_refused(): void
    {
        $review = $this->pendingReview();
        $this->signInAsAdmin();

        $this->post(route('admin.reviews.reject', $review->id), ['rejection_reason' => str_repeat('a', 501)])
            ->assertSessionHasErrors('rejection_reason');

        $this->assertSame(Review::PENDING, $review->fresh()->status);
    }

    public function test_the_student_reads_the_reason_on_their_own_review(): void
    {
        $student = $this->student();
        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $student->courses()->attach($course->id, ['status' => 'approve']);

        $review = Review::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'rating' => 2,
            'body' => 'Words the academy turned down.',
        ]);

        $this->signInAsAdmin();
        $this->post(route('admin.reviews.reject', $review->id), ['rejection_reason' => self::REASON]);

        $this->actingAs($student, 'student')
            ->get(route('student.enrollments'))
            ->assertOk()
            ->assertSee(self::REASON)
            ->assertDontSee(__('reviews.rejected_locked'));
    }

    public function test_a_refusal_from_before_the_reason_was_asked_for_still_reads_honestly(): void
    {
        $student = $this->student();
        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $student->courses()->attach($course->id, ['status' => 'approve']);

        Review::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'rating' => 2,
            'body' => 'Refused before the reason was asked for.',
            'status' => Review::REJECTED,
        ]);

        // No reason on the row: the page says the academy did not record one
        // rather than showing an empty line where a reason should be.
        $this->actingAs($student, 'student')
            ->get(route('student.enrollments'))
            ->assertOk()
            ->assertSee(__('reviews.rejected_locked'));
    }

    public function test_the_notice_to_the_student_carries_the_reason(): void
    {
        Notification::fake();

        $student = $this->student();
        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $student->courses()->attach($course->id, ['status' => 'approve']);

        $review = Review::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'rating' => 2,
            'body' => 'Words the academy turned down.',
        ]);

        $this->signInAsAdmin();
        $this->post(route('admin.reviews.reject', $review->id), ['rejection_reason' => self::REASON]);

        Notification::assertSentTo($student, ReviewRejected::class, function ($notification) {
            $data = $notification->toArray($notification->review->student);

            return str_contains($data['body'], self::REASON);
        });
    }

    public function test_publishing_a_refused_review_takes_the_reason_with_it(): void
    {
        $review = $this->pendingReview();
        $this->signInAsAdmin();

        $this->post(route('admin.reviews.reject', $review->id), ['rejection_reason' => self::REASON]);
        $this->assertSame(self::REASON, $review->fresh()->rejection_reason);

        $this->post(route('admin.reviews.approve', $review->id));

        $review->refresh();

        $this->assertSame(Review::PUBLISHED, $review->status);
        // A published review never carries a reason it was once refused for.
        $this->assertNull($review->rejection_reason);
    }

    public function test_the_admin_form_asks_for_the_reason_in_both_languages(): void
    {
        $this->pendingReview();
        $this->signInAsAdmin();

        $this->get(route('admin.reviews.index'))
            ->assertOk()
            ->assertSee(__('reviews.reason_label'))
            ->assertSee('name="rejection_reason"', false);

        $this->withSession(['locale' => 'ar'])
            ->get(route('admin.reviews.index'))
            ->assertOk()
            ->assertSee(__('reviews.reason_label'));
    }
}
