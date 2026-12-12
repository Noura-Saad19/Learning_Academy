<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Student;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CourseStudentSeeder extends Seeder
{
    /**
     * How many demo enrolments the site is seeded with.
     */
    public const DEMO_ENROLMENTS = 20;

    /**
     * Run the database seeds.
     *
     * The seeder used to pick 20 random pairs every time it ran, so a second
     * seed added another set of enrolments, and the same pair could be picked
     * twice. It now fills the table up to the demo count with pairs that are
     * not there yet.
     *
     * @return void
     */
    public function run()
    {
        $missing = self::DEMO_ENROLMENTS - DB::table('course_student')->count();

        if ($missing <= 0) {
            return;
        }

        $courseIds = Course::pluck('id');
        $studentIds = Student::pluck('id');

        if ($courseIds->isEmpty() || $studentIds->isEmpty()) {
            return;
        }

        $taken = DB::table('course_student')
            ->get(['course_id', 'student_id'])
            ->map(function ($row) {
                return $row->course_id.'-'.$row->student_id;
            })
            ->flip();

        $pairs = [];

        foreach ($courseIds as $courseId) {
            foreach ($studentIds as $studentId) {
                if (! $taken->has($courseId.'-'.$studentId)) {
                    $pairs[] = [$courseId, $studentId];
                }
            }
        }

        shuffle($pairs);

        $rows = [];

        foreach (array_slice($pairs, 0, $missing) as [$courseId, $studentId]) {
            $rows[] = [
                'course_id' => $courseId,
                'student_id' => $studentId,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        // course_student has a unique index on the pair, so a pair that raced
        // into the table is skipped rather than stopping the seed.
        DB::table('course_student')->insertOrIgnore($rows);
    }
}
