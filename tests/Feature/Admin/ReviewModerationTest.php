<?php

namespace Tests\Feature\Admin;

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\Course;
use App\Models\Review;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * The only door between a student's words and the course page.
 *
 * Until an admin publishes a review, it is invisible to the public; once one is
 * rejected, it stays invisible until an admin says otherwise.
 */
class ReviewModerationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_a_guest_is_sent_to_the_admin_login_page(): void
    {
        $this->get(route('admin.reviews.index'))->assertRedirect(route('admin.login'));
    }

    public function test_a_guest_cannot_publish_or_reject_a_review(): void
    {
        $review = Review::factory()->create();

        $this->post(route('admin.reviews.approve', $review->id))->assertRedirect(route('admin.login'));
        $this->post(route('admin.reviews.reject', $review->id), ['rejection_reason' => 'It names a person who is not in the course.'])->assertRedirect(route('admin.login'));

        $this->assertSame(Review::PENDING, $review->fresh()->status);
    }

    public function test_a_student_session_does_not_open_the_review_queue(): void
    {
        $student = $this->student();

        $this->actingAs($student, 'student')
            ->get(route('admin.reviews.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_the_queue_lists_the_reviews_waiting_for_a_decision(): void
    {
        $waiting = Review::factory()->create(['body' => 'The words waiting for a decision.']);
        Review::factory()->published()->create(['body' => 'The words already published.']);
        Review::factory()->rejected()->create(['body' => 'The words already rejected.']);

        $this->signInAsAdmin();

        $response = $this->get(route('admin.reviews.index'));

        $response->assertOk();
        $response->assertSee('The words waiting for a decision.');
        $response->assertDontSee('The words already published.');
        $response->assertDontSee('The words already rejected.');
        $response->assertSee($waiting->student->name);
        $response->assertSee('academy-status--pending');
        $response->assertSee('academy-table-action--danger');

        $response->assertViewHas('counts', [
            Review::PENDING => 1,
            Review::PUBLISHED => 1,
            Review::REJECTED => 1,
            'all' => 3,
        ]);
    }

    public function test_the_queue_can_be_asked_for_every_review(): void
    {
        Review::factory()->create(['body' => 'The words waiting for a decision.']);
        Review::factory()->published()->create(['body' => 'The words already published.']);
        Review::factory()->rejected()->create(['body' => 'The words already rejected.']);

        $this->signInAsAdmin();

        $response = $this->get(route('admin.reviews.index', ['status' => 'all']));

        $response->assertOk();
        $response->assertSee('The words waiting for a decision.');
        $response->assertSee('The words already published.');
        $response->assertSee('The words already rejected.');
    }

    public function test_publishing_a_review_puts_it_on_the_course_page(): void
    {
        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $review = Review::factory()->create([
            'course_id' => $course->id,
            'rating' => 5,
            'body' => 'The trainer answered every question.',
        ]);

        $this->signInAsAdmin();

        $this->from(route('admin.reviews.index'))
            ->post(route('admin.reviews.approve', $review->id))
            ->assertRedirect(route('admin.reviews.index'))
            ->assertSessionHas('status', 'The review is published on the course page.');

        $this->assertSame(Review::PUBLISHED, $review->fresh()->status);

        $page = $this->get(route('front.show', [$course->category_id, $course->id]));
        $page->assertOk();
        $page->assertSee('The trainer answered every question.');
        $page->assertSee('5.0 out of 5');
    }

    public function test_rejecting_a_review_keeps_it_off_the_course_page(): void
    {
        $course = Course::factory()->create();
        $review = Review::factory()->create([
            'course_id' => $course->id,
            'body' => 'Words the academy does not want on the page.',
        ]);

        $this->signInAsAdmin();

        $this->from(route('admin.reviews.index'))
            ->post(route('admin.reviews.reject', $review->id), ['rejection_reason' => 'It names a person who is not in the course.'])
            ->assertSessionHas('status', 'The review was rejected and stays off the course page.');

        $this->assertSame(Review::REJECTED, $review->fresh()->status);

        $page = $this->get(route('front.show', [$course->category_id, $course->id]));
        $page->assertOk();
        $page->assertDontSee('Words the academy does not want on the page.');
        $page->assertSee('No reviews yet.');
    }

    public function test_a_published_review_can_be_taken_back_and_published_again(): void
    {
        $review = Review::factory()->published()->create();

        $this->signInAsAdmin();

        $this->post(route('admin.reviews.reject', $review->id), ['rejection_reason' => 'It names a person who is not in the course.']);
        $this->assertSame(Review::REJECTED, $review->fresh()->status);

        $this->post(route('admin.reviews.approve', $review->id));
        $this->assertSame(Review::PUBLISHED, $review->fresh()->status);
    }

    public function test_the_decision_routes_are_post_only(): void
    {
        $review = Review::factory()->create();

        $this->signInAsAdmin();

        $this->get(route('admin.reviews.approve', $review->id))->assertStatus(405);
        $this->get(route('admin.reviews.reject', $review->id))->assertStatus(405);

        $this->assertSame(Review::PENDING, $review->fresh()->status);
    }

    public function test_the_queue_forms_carry_a_csrf_token(): void
    {
        Review::factory()->create();

        $this->signInAsAdmin();

        $response = $this->get(route('admin.reviews.index'));

        $response->assertOk();
        // one token per decision form: publishing and rejecting are two POSTs
        $response->assertSee('name="_token"', false);
        $response->assertSee(route('admin.reviews.approve', 1), false);
        $response->assertSee(route('admin.reviews.reject', 1), false);
    }

    public function test_the_decision_routes_are_behind_csrf_protection(): void
    {
        foreach (['admin.reviews.approve', 'admin.reviews.reject'] as $name) {
            $middleware = app('router')->gatherRouteMiddleware(
                Route::getRoutes()->getByName($name)
            );

            $this->assertContains(VerifyCsrfToken::class, $middleware, $name);
        }
    }

    public function test_an_admin_cannot_publish_a_review_that_is_not_there(): void
    {
        $this->signInAsAdmin();

        $this->post(route('admin.reviews.approve', 9999))->assertNotFound();
    }

    private function student(): Student
    {
        return Student::create([
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
            'password' => Hash::make('secret-password'),
            'email_verified_at' => now(),
        ]);
    }
}
