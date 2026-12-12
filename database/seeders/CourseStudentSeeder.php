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

        for ($i = 0; $i < 20; $i++) {
            DB::table('course_student')->insert([
                'course_id' => $courseIds->random(),
                'student_id' => $studentIds->random(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
