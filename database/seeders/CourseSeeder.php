<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Course;
use App\Models\Trainer;
use Illuminate\Database\Seeder;

class CourseSeeder extends Seeder
{
    /**
     * The places a seeded course starts with.
     */
    public const DEMO_CAPACITY = 20;

    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $trainerIds = Trainer::pluck('id');

        if ($trainerIds->isEmpty()) {
            // a course needs a trainer, and TrainerSeeder runs before this one
            return;
        }

        // firstOrCreate on the category and the name, so seeding twice cannot
        // add a second set of courses. The price and the trainer are only set
        // when the row is created, so a re-seed leaves an edited course alone.
        foreach (['Programming', 'Medical', 'English'] as $name) {
            $category = Category::firstOrCreate(['name' => $name]);

            for ($j = 1; $j <= 6; $j++) {
                Course::firstOrCreate(
                    [
                        'category_id' => $category->id,
                        'name' => $name.' Course '.$j,
                    ],
                    [
                        'trainer_id' => $trainerIds->random(),
                        // the seeded copy is written in English, so that is what
                        // the seeded courses are taught in
                        'language' => Course::DEFAULT_LANGUAGE,
                        'small_desc' => 'Lorem Ipsum is simply dummy text of the printing and typesetting industry.',
                        'desc' => "Lorem Ipsum has been the industry's standard dummy text ever since the 1500s, when an unknown printer took a galley of type and scrambled it to make a type specimen book. It has survived not only five centuries, but also the leap into electronic typesetting, remaining essentially unchanged. It was popularised in the 1960s with the release of Letraset sheets containing Lorem Ipsum passages, and more recently with desktop publishing software like Aldus PageMaker including versions of Lorem Ipsum.",
                        'price' => rand(1000, 5000),
                        // A seeded course is a course with places, so a fresh
                        // seed does not leave every card saying there is no
                        // limit. Like the price and the trainer, it is only
                        // written when the row is created: a capacity she has
                        // set by hand on a course survives a re-seed. Twenty is
                        // under Course::CAPACITY_MAX and far above the twenty
                        // demo enrolments spread over eighteen courses, so no
                        // seeded course starts out full.
                        'capacity' => self::DEMO_CAPACITY,
                        // A seeded course is on the catalogue from the moment it
                        // exists: approved_at is what the public site reads, and
                        // the migration that backfills it runs before this seeder
                        // on a fresh install, so without this line every seeded
                        // course sits in "waiting for approval" and every course
                        // page answers 404 on a brand new install.
                        'approved_at' => now(),
                        'img' => $category->id.$j.'.png',
                    ]
                );
            }
        }
    }
}
