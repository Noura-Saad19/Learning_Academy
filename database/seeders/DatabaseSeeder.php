<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        $this->call([
            AdminSeeder::class,
            SettingSeeder::class,
            CategorySeeder::class,
            TrainerSeeder::class,
            CourseSeeder::class,
            StudentSeeder::class,
            CourseStudentSeeder::class,
            DemoStudentSeeder::class,
            DemoTrainerSeeder::class,
            // After every seeder that creates a course, so a course added by
            // one of them gets its lessons and reviews too.
            LessonSeeder::class,
            ReviewSeeder::class,
            TestmonialSeeder::class,
            SiteContentSeeder::class,
        ]);
    }
}
