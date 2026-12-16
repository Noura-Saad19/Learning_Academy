<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Student;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CourseStudentSeeder extends Seeder
{
    /**
     * How many demo enrolments the site is seeded with, at least.
     */
    public const DEMO_ENROLMENTS = 40;

    /**
     * How many students every seeded course is given, whatever the total.
     *
     * A course with no student on it has an empty roster and no reviews, and a
     * demo is mostly a visitor clicking through courses. Three is enough for the
     * roster to look used and for the course page to carry a couple of reviews.
     */
    public const DEMO_STUDENTS_PER_COURSE = 3;

    /**
     * Run the database seeds.
     *
     * The seeder used to pick 20 random pairs every time it ran, so a second
     * seed added another set of enrolments, and the same pair could be picked
     * twice. It now fills the table up to the demo count with pairs that are
     * not there yet, and gives every course at least a few students first, so no
     * seeded course is left with an empty roster.
     *
     * A seeded enrolment is approved: these are students part way through a
     * course, not requests waiting on an answer. The three states an admin deals
     * with - waiting, approved, rejected - are all on the demo student's own
     * account, which is where the demo shows them.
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

        $existing = DB::table('course_student')->get(['course_id', 'student_id']);

        $taken = [];
        $perCourse = [];

        foreach ($existing as $row) {
            $taken[$row->course_id.'-'.$row->student_id] = true;
            $perCourse[$row->course_id] = ($perCourse[$row->course_id] ?? 0) + 1;
        }

        $total = $existing->count();
        $rows = [];

        // First, every course up to the per-course minimum.
        foreach ($courseIds as $courseId) {
            $need = self::DEMO_STUDENTS_PER_COURSE - ($perCourse[$courseId] ?? 0);

            if ($need <= 0) {
                continue;
            }

            $candidates = $studentIds
                ->shuffle()
                ->reject(function ($studentId) use ($courseId, $taken) {
                    return isset($taken[$courseId.'-'.$studentId]);
                })
                ->take($need);

            foreach ($candidates as $studentId) {
                $rows[] = $this->row($courseId, $studentId, $total);
                $taken[$courseId.'-'.$studentId] = true;
                $total++;
            }
        }

        // Then top up to the demo count with pairs that are not there yet.
        if ($total < self::DEMO_ENROLMENTS) {
            $pairs = [];

            foreach ($courseIds as $courseId) {
                foreach ($studentIds as $studentId) {
                    if (! isset($taken[$courseId.'-'.$studentId])) {
                        $pairs[] = [$courseId, $studentId];
                    }
                }
            }

            shuffle($pairs);

            foreach (array_slice($pairs, 0, self::DEMO_ENROLMENTS - $total) as [$courseId, $studentId]) {
                $rows[] = $this->row($courseId, $studentId, $total);
                $taken[$courseId.'-'.$studentId] = true;
                $total++;
            }
        }

        // course_student has a unique index on the pair, so a pair that raced
        // into the table is skipped rather than stopping the seed.
        if ($rows !== []) {
            DB::table('course_student')->insertOrIgnore($rows);
        }
    }

    /**
     * One enrolment row, dated so the demo's roster is not all from today.
     *
     * @param  int  $courseId
     * @param  int  $studentId
     * @param  int  $index
     * @return array<string, mixed>
     */
    private function row($courseId, $studentId, $index)
    {
        $at = now()->subDays(($index % 30) + 1);

        return [
            'course_id' => $courseId,
            'student_id' => $studentId,
            'status' => 'approve',
            'created_at' => $at,
            'updated_at' => $at,
        ];
    }
}
