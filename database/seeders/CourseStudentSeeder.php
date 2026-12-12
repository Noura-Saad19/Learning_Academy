<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Student;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CourseStudentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $courseIds = Course::pluck('id');
        $studentIds = Student::pluck('id');

        if ($courseIds->isEmpty() || $studentIds->isEmpty()) {
            return;
        }

        // course_student has a unique index on (student_id, course_id), so the
        // pairs are picked from the whole set instead of at random with
        // repeats, which is what used to put the same pair in twice.
        $pairs = [];

        foreach ($courseIds as $courseId) {
            foreach ($studentIds as $studentId) {
                $pairs[] = [$courseId, $studentId];
            }
        }

        shuffle($pairs);

        $rows = [];

        foreach (array_slice($pairs, 0, 20) as [$courseId, $studentId]) {
            $rows[] = [
                'course_id' => $courseId,
                'student_id' => $studentId,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        // Seeding a database that already has some of these pairs should not
        // stop half way, so the ones already there are skipped.
        DB::table('course_student')->insertOrIgnore($rows);
    }
}
