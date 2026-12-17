<?php

namespace Database\Seeders;

use App\Models\Student;
use Illuminate\Database\Seeder;

class StudentSeeder extends Seeder
{
    /**
     * How many demo students the site is seeded with.
     */
    public const DEMO_STUDENTS = 40;

    /**
     * The specialities the demo students are spread across.
     */
    private const SPECIALITIES = ['Backend', 'Frontend', 'Data', 'Mobile'];

    /**
     * Run the database seeds.
     *
     * These students are written out rather than generated. A factory needs
     * Faker, Faker is a dev dependency, and the demo reset runs on a server
     * installed with --no-dev: the reset deleted the demo and then died on
     * `Class "Faker\Factory" not found`, leaving the site empty. Named fixtures
     * also make the demo the same every time, so a screenshot and this file
     * describe the same site.
     *
     * Seeding twice fills the table up to the demo count and no further, so a
     * second run does not add another forty people.
     *
     * @return void
     */
    public function run()
    {
        for ($i = 1; $i <= self::DEMO_STUDENTS; $i++) {
            $number = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $email = 'demo.student.'.$number.'@learningacademy.test';

            $student = Student::firstOrNew(['email' => $email]);

            if ($student->exists) {
                continue;
            }

            $student->name = 'Demo Student '.$number;
            $student->phone = '0100000'.str_pad((string) $i, 4, '0', STR_PAD_LEFT);
            $student->speciality = self::SPECIALITIES[($i - 1) % count(self::SPECIALITIES)];
            $student->save();
        }
    }
}
