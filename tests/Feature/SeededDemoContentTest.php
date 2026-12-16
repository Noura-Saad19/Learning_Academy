<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\Review;
use Database\Seeders\CourseStudentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The demo has to look like a site that is in use.
 *
 * A visitor who opens a course and finds no lessons, or a course page with no
 * reviews, or a rejected request with a blank line where the reason should be,
 * is looking at the inside of the project rather than at the academy. These
 * tests hold the seeded content to that: every course teaches something, the
 * reviews belong to students who are on the course, and a rejection says why.
 */
class SeededDemoContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_seeded_course_has_its_lessons_in_order(): void
    {
        $this->seed();

        $this->assertGreaterThan(0, Course::count());

        foreach (Course::all() as $course) {
            $lessons = $course->lessons()->orderBy('position')->get();

            $this->assertGreaterThan(1, $lessons->count(), 'course '.$course->name.' has fewer than two lessons');

            // dense positions, one to the number of lessons, which is what the
            // trainer's reorder and the student's reading order both assume
            $this->assertSame(
                range(1, $lessons->count()),
                $lessons->pluck('position')->all(),
                'course '.$course->name.' has gaps in its lesson order'
            );

            foreach ($lessons as $lesson) {
                $this->assertNotSame('', trim((string) $lesson->title));
                $this->assertSame(Lesson::KIND_TEXT, $lesson->kind);
                $this->assertNotSame('', trim((string) $lesson->body), 'lesson '.$lesson->title.' has no content');
            }

            // the public course page lists the preview lessons, so a course
            // with none shows a lesson count and nothing under it
            $this->assertSame(
                1,
                $lessons->where('visibility', Lesson::VISIBILITY_PREVIEW)->count(),
                'course '.$course->name.' does not have exactly one preview lesson'
            );
        }
    }

    public function test_every_seeded_course_has_published_reviews_from_its_own_students(): void
    {
        $this->seed();

        foreach (Course::all() as $course) {
            $reviews = $course->reviews()->published()->get();

            $this->assertGreaterThanOrEqual(
                2,
                $reviews->count(),
                'course '.$course->name.' has fewer than two published reviews'
            );

            foreach ($reviews as $review) {
                $this->assertGreaterThanOrEqual(1, $review->rating);
                $this->assertLessThanOrEqual(5, $review->rating);
                $this->assertNotSame('', trim((string) $review->body));

                $this->assertTrue(
                    $course->students()->where('students.id', $review->student_id)->exists(),
                    'a review on '.$course->name.' belongs to a student who is not enrolled'
                );
            }
        }
    }

    public function test_the_admin_review_queue_is_not_empty(): void
    {
        $this->seed();

        $this->assertGreaterThan(0, Review::pending()->count());
    }

    public function test_a_rejected_request_carries_the_reason_that_was_given(): void
    {
        $this->seed();

        $rejected = DB::table('course_student')->where('status', 'reject')->get();

        $this->assertGreaterThan(0, $rejected->count(), 'the demo has no rejected request to show');

        foreach ($rejected as $row) {
            $this->assertNotNull($row->rejection_reason_id);
            $this->assertNotSame('', trim((string) $row->rejection_reason_en));
            $this->assertNotSame('', trim((string) $row->rejection_reason_ar));

            $this->assertTrue(
                DB::table('rejection_reasons')->where('id', $row->rejection_reason_id)->exists(),
                'a rejection points at a reason that no longer exists'
            );
        }
    }

    public function test_no_seeded_copy_is_lorem_ipsum(): void
    {
        $this->seed();

        $this->assertSame(0, DB::table('courses')->where('small_desc', 'like', '%Lorem Ipsum%')->count());
        $this->assertSame(0, DB::table('courses')->where('desc', 'like', '%Lorem Ipsum%')->count());
        $this->assertSame(0, DB::table('testmonials')->where('desc', 'like', '%Lorem Ipsum%')->count());
    }

    public function test_every_seeded_course_has_students_on_it(): void
    {
        $this->seed();

        $thin = DB::table('course_student')
            ->select('course_id', DB::raw('count(*) as students'))
            ->groupBy('course_id')
            ->havingRaw('count(*) < ?', [CourseStudentSeeder::DEMO_STUDENTS_PER_COURSE])
            ->count();

        $this->assertSame(0, $thin);
    }
}
