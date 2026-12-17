<?php

namespace Tests\Feature\Student;

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\Admin;
use App\Models\Course;
use App\Models\Review;
use App\Models\Student;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * A student writes one review per course they were approved for.
 *
 * The review waits for the academy, so nothing here may reach a public page
 * before an admin has published it, and a student only ever sees their own.
 */
class CourseReviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_a_guest_is_sent_to_the_student_login_page(): void
    {
        $course = Course::factory()->create();

        $this->get(route('student.reviews.edit', $course->id))
            ->assertRedirect(route('student.login'));
    }

    public function test_a_guest_cannot_post_a_review(): void
    {
        $course = Course::factory()->create();

        $this->post(route('student.reviews.store', $course->id), [
            'rating' => 5,
            'body' => 'A review written without signing in.',
        ])->assertRedirect(route('student.login'));

        $this->assertSame(0, Review::count());
    }

    public function test_an_admin_session_does_not_open_the_student_review_form(): void
    {
        $admin = Admin::factory()->create();
        $course = Course::factory()->create();

        $this->actingAs($admin, 'admin')
            ->get(route('student.reviews.edit', $course->id))
            ->assertRedirect(route('student.login'));
    }

    public function test_a_student_with_an_approved_enrolment_can_open_the_form(): void
    {
        $student = $this->student();
        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $this->enroll($student, $course, 'approve');

        $response = $this->actingAs($student, 'student')
            ->get(route('student.reviews.edit', $course->id));

        $response->assertOk();
        $response->assertSee('Laravel From Scratch');
        $response->assertSee('Write a review');
        $response->assertSee('name="_token"', false);
        $response->assertSee('type="radio" name="rating"', false);
        $response->assertSee('value="1" required', false);
    }

    public function test_a_rejected_review_is_locked_and_its_words_are_untouched(): void
    {
        $student = $this->student();
        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $this->enroll($student, $course, 'approve');

        $review = Review::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'rating' => 2,
            'body' => 'First words, which the academy turned down.',
            'status' => Review::REJECTED,
        ]);

        // the form refuses a review the academy has decided, and says why
        $this->actingAs($student, 'student')
            ->get(route('student.reviews.edit', $course->id))
            ->assertForbidden();

        // the list offers no way back in, and says the same thing
        $this->actingAs($student, 'student')
            ->get(route('student.enrollments'))
            ->assertOk()
            ->assertDontSee(route('student.reviews.edit', $course->id))
            ->assertSee(__('reviews.rejected_locked'));

        // and posting to the address directly is refused the same way
        $this->actingAs($student, 'student')
            ->post(route('student.reviews.store', $course->id), [
                'rating' => 5,
                'body' => 'Words the student tried to put in its place.',
            ])->assertForbidden();

        $untouched = $review->fresh();

        $this->assertSame(Review::REJECTED, $untouched->status);
        $this->assertSame(2, (int) $untouched->rating);
        $this->assertSame('First words, which the academy turned down.', $untouched->body);
    }

    public function test_a_published_review_is_locked_to_the_student(): void
    {
        $student = $this->student();
        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $this->enroll($student, $course, 'approve');

        $review = Review::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'rating' => 5,
            'body' => 'The words the academy published.',
            'status' => Review::PUBLISHED,
        ]);

        $this->actingAs($student, 'student')
            ->get(route('student.reviews.edit', $course->id))
            ->assertForbidden();

        $this->actingAs($student, 'student')
            ->post(route('student.reviews.store', $course->id), [
                'rating' => 1,
                'body' => 'Trying to change what was published.',
            ])->assertForbidden();

        $locked = $review->fresh();

        $this->assertSame(Review::PUBLISHED, $locked->status);
        $this->assertSame(5, (int) $locked->rating);
        $this->assertSame('The words the academy published.', $locked->body);
    }

    public function test_a_student_whose_enrolment_is_still_waiting_cannot_review(): void
    {
        $student = $this->student();
        $course = Course::factory()->create();
        $this->enroll($student, $course, 'pending');

        $this->actingAs($student, 'student')
            ->get(route('student.reviews.edit', $course->id))
            ->assertForbidden();

        $this->actingAs($student, 'student')
            ->post(route('student.reviews.store', $course->id), [
                'rating' => 5,
                'body' => 'Not enrolled yet, so this must not be stored.',
            ])->assertForbidden();

        $this->assertSame(0, Review::count());
    }

    public function test_a_student_whose_enrolment_was_rejected_cannot_review(): void
    {
        $student = $this->student();
        $course = Course::factory()->create();
        $this->enroll($student, $course, 'reject');

        $this->actingAs($student, 'student')
            ->get(route('student.reviews.edit', $course->id))
            ->assertForbidden();
    }

    public function test_a_student_who_never_asked_for_the_course_cannot_review(): void
    {
        $student = $this->student();
        $course = Course::factory()->create();

        $this->actingAs($student, 'student')
            ->get(route('student.reviews.edit', $course->id))
            ->assertForbidden();
    }

    public function test_a_review_is_stored_as_pending_and_the_student_is_told(): void
    {
        $student = $this->student();
        $course = Course::factory()->create(['name' => 'Advanced PHP']);
        $this->enroll($student, $course, 'approve');

        $response = $this->actingAs($student, 'student')
            ->from(route('student.reviews.edit', $course->id))
            ->post(route('student.reviews.store', $course->id), [
                'rating' => 5,
                'body' => 'The trainer went slowly through every query.',
            ]);

        $response->assertRedirect(route('student.enrollments'));
        $response->assertSessionHas('status', 'Thanks. Your review of Advanced PHP is waiting for the academy to publish it.');

        $this->assertDatabaseHas('reviews', [
            'student_id' => $student->id,
            'course_id' => $course->id,
            'rating' => 5,
            'body' => 'The trainer went slowly through every query.',
            'status' => Review::PENDING,
        ]);
    }

    public function test_writing_a_second_review_replaces_the_first_one(): void
    {
        $student = $this->student();
        $course = Course::factory()->create();
        $this->enroll($student, $course, 'approve');

        $this->actingAs($student, 'student')->post(route('student.reviews.store', $course->id), [
            'rating' => 3,
            'body' => 'A first thought about the course.',
        ]);

        $this->actingAs($student, 'student')->post(route('student.reviews.store', $course->id), [
            'rating' => 4,
            'body' => 'A second thought about the course.',
        ]);

        $this->assertSame(1, Review::count());

        $review = Review::first();
        $this->assertSame(4, $review->rating);
        $this->assertSame('A second thought about the course.', $review->body);
        $this->assertSame(Review::PENDING, $review->status);
    }

    public function test_the_database_refuses_a_second_review_for_the_same_course(): void
    {
        $student = $this->student();
        $course = Course::factory()->create();

        Review::factory()->create(['student_id' => $student->id, 'course_id' => $course->id]);

        $this->expectException(QueryException::class);

        Review::factory()->create(['student_id' => $student->id, 'course_id' => $course->id]);
    }

    /**
     */
    #[DataProvider('ratingsOutsideTheRange')]
    public function test_the_rating_must_be_a_whole_number_from_one_to_five($rating): void
    {
        $student = $this->student();
        $course = Course::factory()->create();
        $this->enroll($student, $course, 'approve');

        $response = $this->actingAs($student, 'student')
            ->from(route('student.reviews.edit', $course->id))
            ->post(route('student.reviews.store', $course->id), [
                'rating' => $rating,
                'body' => 'The course was worth the time.',
            ]);

        $response->assertSessionHasErrors('rating');
        $this->assertSame(0, Review::count());
    }

    /**
     * @return array<string, array{0: mixed}>
     */
    public static function ratingsOutsideTheRange(): array
    {
        return [
            'nothing chosen' => [''],
            'zero' => [0],
            'six' => [6],
            'not a number' => ['five'],
            'a fraction' => ['4.5'],
        ];
    }

    public function test_the_review_text_is_required(): void
    {
        $student = $this->student();
        $course = Course::factory()->create();
        $this->enroll($student, $course, 'approve');

        $this->actingAs($student, 'student')
            ->from(route('student.reviews.edit', $course->id))
            ->post(route('student.reviews.store', $course->id), ['rating' => 4])
            ->assertSessionHasErrors('body');

        $this->assertSame(0, Review::count());
    }

    public function test_the_review_text_cannot_be_longer_than_two_thousand_characters(): void
    {
        $student = $this->student();
        $course = Course::factory()->create();
        $this->enroll($student, $course, 'approve');

        $this->actingAs($student, 'student')
            ->from(route('student.reviews.edit', $course->id))
            ->post(route('student.reviews.store', $course->id), [
                'rating' => 4,
                'body' => str_repeat('a', 2001),
            ])
            ->assertSessionHasErrors('body');

        $this->assertSame(0, Review::count());
    }

    public function test_a_published_review_cannot_be_edited_through_the_form(): void
    {
        $student = $this->student();
        $course = Course::factory()->create();
        $this->enroll($student, $course, 'approve');

        Review::factory()->published()->create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'body' => 'What the admin read and published.',
        ]);

        // The button is gone from the list, and a typed address gets the same
        // answer: what the academy published is not a draft any more.
        $this->actingAs($student, 'student')
            ->get(route('student.reviews.edit', $course->id))
            ->assertForbidden()
            ->assertSee(__('reviews.published_locked'));
    }

    public function test_a_published_review_cannot_be_replaced_by_posting_the_form(): void
    {
        $student = $this->student();
        $course = Course::factory()->create();
        $this->enroll($student, $course, 'approve');

        $review = Review::factory()->published()->create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'body' => 'What the admin read and published.',
        ]);

        $rating = $review->rating;

        $this->actingAs($student, 'student')->post(route('student.reviews.store', $course->id), [
            'rating' => 2,
            'body' => 'What the student thinks now.',
        ])->assertForbidden();

        $review->refresh();
        $this->assertSame(Review::PUBLISHED, $review->status);
        $this->assertSame('What the admin read and published.', $review->body);
        $this->assertSame($rating, $review->rating);
    }

    public function test_the_list_offers_no_edit_action_once_a_review_is_published(): void
    {
        $student = $this->student();
        $course = Course::factory()->create();
        $this->enroll($student, $course, 'approve');

        Review::factory()->published()->create([
            'student_id' => $student->id,
            'course_id' => $course->id,
        ]);

        $list = $this->actingAs($student, 'student')->get(route('student.enrollments'));
        $list->assertOk();
        $list->assertDontSee(__('reviews.edit_review'));
        $list->assertDontSee(route('student.reviews.edit', $course->id));
        // The row still reports where the review stands.
        $list->assertSee(__('reviews.status_published_short'));
    }

    public function test_a_pending_review_is_still_editable(): void
    {
        $student = $this->student();
        $course = Course::factory()->create();
        $this->enroll($student, $course, 'approve');

        $review = Review::factory()->create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'body' => 'Waiting for the academy.',
        ]);

        $this->actingAs($student, 'student')
            ->get(route('student.reviews.edit', $course->id))
            ->assertOk();

        $this->actingAs($student, 'student')->post(route('student.reviews.store', $course->id), [
            'rating' => 3,
            'body' => 'A second attempt.',
        ])->assertRedirect(route('student.enrollments'));

        $review->refresh();
        $this->assertSame('A second attempt.', $review->body);
        $this->assertSame(Review::PENDING, $review->status);
    }

    public function test_only_a_review_still_waiting_for_a_decision_can_be_edited(): void
    {
        $student = $this->student();
        $course = Course::factory()->create();
        $this->enroll($student, $course, 'approve');

        $review = Review::factory()->create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'status' => Review::PENDING,
            'body' => 'Waiting for the academy to read it.',
        ]);

        // pending: the writer's own, and open to them
        $this->actingAs($student, 'student')
            ->get(route('student.reviews.edit', $course->id))
            ->assertOk()
            ->assertSee('Waiting for the academy to read it.');

        $this->actingAs($student, 'student')->post(route('student.reviews.store', $course->id), [
            'rating' => 4,
            'body' => 'A second attempt while it waits.',
        ])->assertRedirect(route('student.enrollments'));

        $review->refresh();
        $this->assertSame('A second attempt while it waits.', $review->body);
        $this->assertSame(Review::PENDING, $review->status);

        // rejected: closed, and the words stay
        $review->forceFill(['status' => Review::REJECTED, 'body' => 'Refused the first time.'])->save();

        $this->actingAs($student, 'student')
            ->get(route('student.reviews.edit', $course->id))
            ->assertForbidden();

        $this->actingAs($student, 'student')->post(route('student.reviews.store', $course->id), [
            'rating' => 5,
            'body' => 'Trying again after the refusal.',
        ])->assertForbidden();

        $review->refresh();
        $this->assertSame('Refused the first time.', $review->body);
        $this->assertSame(Review::REJECTED, $review->status);
    }

    public function test_a_student_does_not_see_another_students_review_before_it_is_published(): void
    {
        $course = Course::factory()->create();

        $writer = $this->student('Mona Ibrahim', 'mona@example.com');
        $reader = $this->student('Hala Fathy', 'hala@example.com');
        $this->enroll($writer, $course, 'approve');
        $this->enroll($reader, $course, 'approve');

        Review::factory()->create([
            'student_id' => $writer->id,
            'course_id' => $course->id,
            'body' => 'Secret draft words about the course.',
        ]);

        $form = $this->actingAs($reader, 'student')->get(route('student.reviews.edit', $course->id));
        $form->assertOk();
        $form->assertDontSee('Secret draft words about the course.');

        $list = $this->actingAs($reader, 'student')->get(route('student.enrollments'));
        $list->assertOk();
        $list->assertDontSee('Secret draft words about the course.');
        $list->assertSee('Write a review');
    }

    public function test_a_student_sees_their_own_review_on_the_form_and_its_status(): void
    {
        $student = $this->student();
        $course = Course::factory()->create();
        $this->enroll($student, $course, 'approve');

        Review::factory()->create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'body' => 'My own words about the course.',
        ]);

        $response = $this->actingAs($student, 'student')
            ->get(route('student.reviews.edit', $course->id));

        $response->assertOk();
        $response->assertSee('My own words about the course.');
        $response->assertSee('Edit your review');
        $response->assertSee('Waiting for the academy to read it');
    }

    public function test_the_student_area_offers_the_form_only_for_an_approved_course(): void
    {
        $student = $this->student();
        $approved = Course::factory()->create(['name' => 'Approved Course']);
        $waiting = Course::factory()->create(['name' => 'Waiting Course']);
        $this->enroll($student, $approved, 'approve');
        $this->enroll($student, $waiting, 'pending');

        $response = $this->actingAs($student, 'student')->get(route('student.enrollments'));

        $response->assertOk();
        $response->assertSee(route('student.reviews.edit', $approved->id));
        $response->assertDontSee(route('student.reviews.edit', $waiting->id));
    }

    public function test_the_review_route_is_behind_csrf_protection(): void
    {
        $middleware = app('router')->gatherRouteMiddleware(
            Route::getRoutes()->getByName('student.reviews.store')
        );

        $this->assertContains(VerifyCsrfToken::class, $middleware);
    }

    public function test_the_rating_is_a_row_of_five_stars_with_one_radio_behind_each(): void
    {
        $student = $this->student();
        $course = Course::factory()->create();
        $this->enroll($student, $course, 'approve');

        $response = $this->actingAs($student, 'student')
            ->get(route('student.reviews.edit', $course->id));

        $response->assertOk();
        $response->assertSee('class="review_rating" role="radiogroup"', false);
        $response->assertSee('class="review_rating-glyph" aria-hidden="true">★</span>', false);

        // five radios, the same name and the same 1..5 values as before
        $this->assertSame(5, substr_count($response->getContent(), 'type="radio" name="rating"'));

        foreach (range(1, 5) as $rating) {
            $response->assertSee('id="rating-'.$rating.'" value="'.$rating.'" required', false);
            // and each one carries its number, which is what a screen reader reads
            $response->assertSee('class="sr-only">'.$rating.' out of 5</span>', false);
        }

        // the five labelled buttons are gone
        $response->assertDontSee('class="form-check-input"', false);
        $response->assertDontSee('review_choice', false);
    }

    public function test_the_star_of_the_rating_the_student_already_gave_is_the_one_checked(): void
    {
        $student = $this->student();
        $course = Course::factory()->create();
        $this->enroll($student, $course, 'approve');

        Review::factory()->create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'rating' => 3,
        ]);

        $response = $this->actingAs($student, 'student')
            ->get(route('student.reviews.edit', $course->id));

        $response->assertOk();
        $this->assertMatchesRegularExpression('/id="rating-3"[^>]*checked/', $response->getContent());
        $this->assertDoesNotMatchRegularExpression('/id="rating-2"[^>]*checked/', $response->getContent());
        $this->assertDoesNotMatchRegularExpression('/id="rating-4"[^>]*checked/', $response->getContent());
    }

    public function test_the_stars_speak_arabic_on_a_right_to_left_page(): void
    {
        $student = $this->student();
        $course = Course::factory()->create();
        $this->enroll($student, $course, 'approve');

        $response = $this->actingAs($student, 'student')
            ->withLocale('ar')
            ->get(route('student.reviews.edit', $course->id));

        $response->assertOk();
        $response->assertSee('dir="rtl"', false);
        $response->assertSee('تقييمك');
        $response->assertSee('class="sr-only">3 من 5</span>', false);
        $this->assertSame(5, substr_count($response->getContent(), 'type="radio" name="rating"'));
    }

    private function student(string $name = 'Mona Ibrahim', string $email = 'mona@example.com'): Student
    {
        return Student::create([
            'name' => $name,
            'email' => $email,
            'speciality' => 'Backend',
            'password' => Hash::make('secret-password'),
            'email_verified_at' => now(),
        ]);
    }

    private function enroll(Student $student, Course $course, string $status): void
    {
        $student->courses()->attach($course->id, ['status' => $status]);
    }
}
