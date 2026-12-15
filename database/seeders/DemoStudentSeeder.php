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

    public const PASSWORD = 'DemoAcademy-2026!';

    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $student = Student::firstOrNew(['email' => self::EMAIL]);
        $isNewStudent = ! $student->exists;
        $student->name = 'Demo Student';
        $student->speciality = 'Backend';
        if ($isNewStudent) {
            $student->password = Hash::make(self::PASSWORD);
        }
        // The demo account is usable straight away, so its address counts as
        // confirmed.
        $student->email_verified_at = now();
        $student->save();

        $statuses = ['pending', 'approve', 'reject'];

        foreach (Course::orderBy('id')->take(count($statuses))->get() as $index => $course) {
            if (! $student->courses()->where('course_id', $course->id)->exists()) {
                $student->courses()->attach($course->id, [
                    'status' => $statuses[$index],
                    'created_at' => now()->subDays($index + 2),
                    'updated_at' => now()->subDays($index + 2),
                ]);
            }
        }
    }
}
