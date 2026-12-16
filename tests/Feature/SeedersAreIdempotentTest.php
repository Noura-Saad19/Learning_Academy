<?php

namespace Tests\Feature;

use Database\Seeders\CourseStudentSeeder;
use Database\Seeders\DemoStudentSeeder;
use Database\Seeders\StudentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Seeding is something people run again, on a database that already has the
 * demo data. It used to add a second copy of everything every time.
 */
class SeedersAreIdempotentTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, int>
     */
    private function counts(): array
    {
        $counts = [];

        foreach (['admins', 'categories', 'trainers', 'courses', 'students', 'course_student', 'testmonials', 'settings', 'site_contents'] as $table) {
            $counts[$table] = DB::table($table)->count();
        }

        return $counts;
    }

    public function test_seeding_again_changes_nothing(): void
    {
        $this->seed();

        $afterOne = $this->counts();

        $this->seed();
        $this->seed();

        $this->assertSame($afterOne, $this->counts());
    }

    public function test_reseeding_keeps_the_demo_student_password_hash_byte_identical(): void
    {
        $this->seed();

        $passwordHash = DB::table('students')
            ->where('email', DemoStudentSeeder::EMAIL)
            ->value('password');

        $this->seed();

        $this->assertSame(
            $passwordHash,
            DB::table('students')->where('email', DemoStudentSeeder::EMAIL)->value('password')
        );
    }

    public function test_a_seeded_database_holds_one_set_of_demo_rows(): void
    {
        $this->seed();
        $this->seed();

        $this->assertSame(1, DB::table('admins')->count());
        $this->assertSame(3, DB::table('categories')->count());
        $this->assertSame(5, DB::table('trainers')->count());
        $this->assertSame(18, DB::table('courses')->count());
        $this->assertSame(3, DB::table('testmonials')->count());
        $this->assertSame(1, DB::table('settings')->count());
        $this->assertSame(1, DB::table('site_contents')->count());

        // the demo students, plus the demo account the seeder adds
        $this->assertSame(StudentSeeder::DEMO_STUDENTS + 1, DB::table('students')->count());

        // every course carries at least the per-course number of students
        $thin = DB::table('course_student')
            ->select('course_id', DB::raw('count(*) as students'))
            ->groupBy('course_id')
            ->havingRaw('count(*) < ?', [CourseStudentSeeder::DEMO_STUDENTS_PER_COURSE])
            ->count();

        $this->assertSame(0, $thin, 'a seeded course was left with fewer students than the seeder promises');

        // the demo enrolments, plus the three the demo account gets
        $this->assertGreaterThanOrEqual(
            CourseStudentSeeder::DEMO_ENROLMENTS + 3,
            DB::table('course_student')->count()
        );
    }
}
