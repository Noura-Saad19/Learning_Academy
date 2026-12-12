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
     * Run the database seeds.
     *
     * The factory makes a new random person every time it runs, so seeding
     * twice used to add another 40 students with different names and emails.
     * It now fills the table up to the demo count and no further.
     *
     * @return void
     */
    public function run()
    {
        $missing = self::DEMO_STUDENTS - Student::count();

        if ($missing > 0) {
            Student::factory()->count($missing)->create();
        }
    }
}
