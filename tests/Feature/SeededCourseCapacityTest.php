<?php

namespace Tests\Feature;

use App\Models\Course;
use Database\Seeders\CourseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * A seeded course is a course with places.
 *
 * The capacity column was never seeded, so every card on a fresh install said
 * there was no limit and the limits had to be set by hand on all eighteen.
 */
class SeededCourseCapacityTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_seeded_course_has_the_demo_capacity(): void
    {
        $this->seed();

        $capacities = DB::table('courses')->pluck('capacity');

        $this->assertCount(18, $capacities);

        foreach ($capacities as $capacity) {
            $this->assertSame(CourseSeeder::DEMO_CAPACITY, $capacity);
        }
    }

    public function test_no_seeded_course_starts_out_full(): void
    {
        $this->seed();

        $this->assertLessThan(
            Course::CAPACITY_MAX,
            CourseSeeder::DEMO_CAPACITY,
            'the demo capacity has to be a capacity the admin form would accept'
        );

        foreach (Course::all() as $course) {
            $this->assertNotNull($course->capacity, $course->name.' was seeded without a capacity');
            $this->assertGreaterThan(
                $course->approvedStudentCount(),
                $course->capacity,
                $course->name.' was seeded with no place left, so it would open with a warning'
            );
            $this->assertTrue($course->hasRoomForAnotherStudent(), $course->name.' has no room after seeding');
        }
    }

    public function test_reseeding_leaves_a_capacity_set_by_hand_alone(): void
    {
        $this->seed();

        $course = Course::firstOrFail();
        $course->capacity = 3;
        $course->save();

        $this->seed();

        $this->assertSame(3, $course->fresh()->capacity);
    }
}
