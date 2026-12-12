<?php

namespace Tests\Feature\Front;

use App\Models\Category;
use App\Models\Course;
use App\Models\Review;
use App\Models\Student;
use App\Models\Testmonial;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * What a visitor sees: the published reviews of a course, and the rating of the
 * trainer who teaches it.
 *
 * A review nobody has published is not a smaller part of the page: it is not
 * there at all, and it does not move the average.
 */
class CourseReviewsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_the_course_page_shows_the_average_and_the_published_reviews(): void
    {
        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $this->reviewed($course, 'Mona Ibrahim', 5, 'Clear and patient with every question.');
        $this->reviewed($course, 'Hala Fathy', 4, 'Lots of practice on real projects.');

        $response = $this->get(route('front.show', [$course->category_id, $course->id]));

        $response->assertOk();
        $response->assertSee('Reviews');
        $response->assertSee('Clear and patient with every question.');
        $response->assertSee('Lots of practice on real projects.');
        $response->assertSee('Mona Ibrahim');
        $response->assertSee('Hala Fathy');
        $response->assertSee('4.5 out of 5');
        $response->assertSee('2 reviews');
    }

    public function test_a_review_the_academy_has_not_published_is_not_on_the_page(): void
    {
        $course = Course::factory()->create();

        $this->reviewed($course, 'Mona Ibrahim', 5, 'The published words.');

        Review::factory()->create([
            'course_id' => $course->id,
            'rating' => 1,
            'body' => 'The waiting words.',
            'status' => Review::PENDING,
        ]);
        Review::factory()->rejected()->create([
            'course_id' => $course->id,
            'rating' => 1,
            'body' => 'The rejected words.',
            'status' => Review::REJECTED,
        ]);

        $response = $this->get(route('front.show', [$course->category_id, $course->id]));

        $response->assertOk();
        $response->assertSee('The published words.');
        $response->assertDontSee('The waiting words.');
        $response->assertDontSee('The rejected words.');

        // One review was published, so the average is that one alone.
        $response->assertSee('5.0 out of 5');
        $response->assertSee('1 review');
        $response->assertDontSee('3 reviews');
    }

    public function test_a_course_nobody_has_reviewed_says_so(): void
    {
        $course = Course::factory()->create();

        $response = $this->get(route('front.show', [$course->category_id, $course->id]));

        $response->assertOk();
        $response->assertSee('No reviews yet.');
        $response->assertDontSee('out of 5');
    }

    public function test_the_trainer_average_is_taken_across_every_course_they_teach(): void
    {
        $trainer = Trainer::factory()->create(['name' => 'James Carter']);

        $course = Course::factory()->create(['trainer_id' => $trainer->id]);
        $other = Course::factory()->create(['trainer_id' => $trainer->id]);

        $this->reviewed($course, 'Mona Ibrahim', 5, 'Worth every hour.');
        $this->reviewed($other, 'Hala Fathy', 3, 'Good, but rushed at the end.');

        $response = $this->get(route('front.show', [$course->category_id, $course->id]));

        $response->assertOk();
        $response->assertSee('James Carter');
        // (5 + 3) / 2 across both courses, not the 5.0 of this course alone.
        $response->assertSee('4.0');
        $response->assertSee('2 reviews');
    }

    public function test_a_trainer_nobody_has_reviewed_has_no_rating_yet(): void
    {
        $course = Course::factory()->create();

        $response = $this->get(route('front.show', [$course->category_id, $course->id]));

        $response->assertOk();
        $response->assertSee('No reviews yet');
    }

    public function test_a_review_waiting_for_the_academy_does_not_move_the_trainer_average(): void
    {
        $trainer = Trainer::factory()->create(['name' => 'James Carter']);
        $course = Course::factory()->create(['trainer_id' => $trainer->id]);

        $this->reviewed($course, 'Mona Ibrahim', 5, 'Worth every hour.');
        Review::factory()->create([
            'course_id' => $course->id,
            'rating' => 1,
            'body' => 'Waiting for a decision.',
        ]);

        $response = $this->get(route('front.show', [$course->category_id, $course->id]));

        $response->assertOk();
        $response->assertSee('5.0');
        $response->assertSee('1 review');
    }

    public function test_the_trainer_average_appears_on_the_category_page(): void
    {
        $category = Category::factory()->create(['name' => 'Programming']);
        $trainer = Trainer::factory()->create(['name' => 'James Carter']);

        $first = Course::factory()->create([
            'category_id' => $category->id,
            'trainer_id' => $trainer->id,
            'name' => 'PHP Basics',
        ]);
        $second = Course::factory()->create([
            'category_id' => $category->id,
            'trainer_id' => $trainer->id,
            'name' => 'PHP Deep Dive',
        ]);

        $this->reviewed($first, 'Mona Ibrahim', 5, 'Straight to the point.');
        $this->reviewed($second, 'Hala Fathy', 4, 'Good pace.');

        $response = $this->get(route('front.category', $category->id));

        $response->assertOk();
        $response->assertSee('PHP Basics');
        $response->assertSee('PHP Deep Dive');
        // Both cards show the same trainer, and the average covers both courses.
        $this->assertSame(2, substr_count($response->getContent(), '4.5'));
        $response->assertSee('2 reviews');
    }

    public function test_the_testimonials_the_site_was_seeded_with_are_still_there(): void
    {
        Testmonial::create([
            'name' => 'Chris Dawson',
            'spec' => 'Frontend Web Developer',
            'desc' => 'The seeded quote the homepage has always shown.',
            'img' => '1.png',
        ]);

        $course = Course::factory()->create();
        $this->reviewed($course, 'Mona Ibrahim', 5, 'A review of a course, not a testimonial.');

        $homepage = $this->get(route('front.homepage'));

        $homepage->assertOk();
        $homepage->assertSee('The seeded quote the homepage has always shown.');
        $homepage->assertSee('Chris Dawson');
        // A course review belongs to the course page, not to the testimonials.
        $homepage->assertDontSee('A review of a course, not a testimonial.');
    }

    /**
     * A published review by a student with that name.
     */
    private function reviewed(Course $course, string $studentName, int $rating, string $body): Review
    {
        $student = Student::create([
            'name' => $studentName,
            'email' => strtolower(str_replace(' ', '.', $studentName)).'@example.com',
            'password' => Hash::make('secret-password'),
            'email_verified_at' => now(),
        ]);

        return Review::factory()->published()->create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'rating' => $rating,
            'body' => $body,
        ]);
    }
}
