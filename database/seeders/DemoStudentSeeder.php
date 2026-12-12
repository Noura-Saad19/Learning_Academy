<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Student;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoStudentSeeder extends Seeder
{
    /**
     * The student account created by this seeder. Change the password before
     * putting the site anywhere public.
     */
    public const EMAIL = 'student@learningacademy.test';

    public const PASSWORD = 'password';

    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $student = Student::firstOrNew(['email' => self::EMAIL]);
        $student->name = 'Demo Student';
        $student->speciality = 'Backend';
        $student->password = Hash::make(self::PASSWORD);
        $student->save();

        $statuses = ['pending', 'approve', 'reject'];

        foreach (Course::orderBy('id')->take(count($statuses))->get() as $index => $course) {
            if (! $student->courses()->where('course_id', $course->id)->exists()) {
                $student->courses()->attach($course->id, ['status' => $statuses[$index]]);
            }
        }
    }
}
