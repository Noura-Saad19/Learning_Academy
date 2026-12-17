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
     * What a seeded course says about itself, by category.
     *
     * The site used to be seeded with a lorem ipsum paragraph on every card,
     * which is the first thing a visitor reads and the least convincing thing on
     * the page. This is the copy that stands in its place: what the course
     * covers and who it is for, in two or three sentences.
     *
     * @return array<string, array<string, string>>
     */
    public const COPY = [
        'Programming' => [
            'small_desc' => 'Learn to write programs that run, from your first line to a small finished project.',
            'desc' => 'A practical introduction to programming: setting up your tools, writing and running your first program, and understanding the values and types you are working with. Later lessons cover decisions, loops and keeping a program readable. You finish by building a small project of your own.',
        ],
        'Medical' => [
            'small_desc' => 'The vocabulary, the history and the examination, taught in the order you use them.',
            'desc' => 'A grounding in clinical method for students at the start of their training: the terms for position and structure, how to take a patient history, and the examination sequence and why it is fixed. The course closes on one case followed from first complaint to plan.',
        ],
        'English' => [
            'small_desc' => 'Speak and write with more confidence, one tense and one phrase at a time.',
            'desc' => 'English for work and study, built around the tenses people actually get wrong and the vocabulary that comes up in meetings and email. Each lesson is short, has an exercise you can finish the same day, and ends with something to say out loud.',
        ],
    ];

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
        foreach (['Programming', 'Medical', 'English'] as $position => $name) {
            // The picture's name follows the position in this list, not the
            // category's id. The demo ships 11.png to 16.png, 21.png to 26.png
            // and 31.png to 36.png, so a category whose id is not 1, 2 or 3 -
            // every category after a reset, because DELETE does not put the
            // auto-increment back - asked for a file that does not exist and
            // the catalogue showed the placeholder instead.
            $shelf = $position + 1;
            $category = Category::firstOrCreate(['name' => $name]);
            $copy = self::COPY[$name];

            for ($j = 1; $j <= 6; $j++) {
                $course = Course::firstOrCreate(
                    [
                        'category_id' => $category->id,
                        'name' => $name.' Course '.$j,
                    ],
                    [
                        'trainer_id' => $trainerIds->random(),
                        // the seeded copy is written in English, so that is what
                        // the seeded courses are taught in
                        'language' => Course::DEFAULT_LANGUAGE,
                        'small_desc' => $copy['small_desc'],
                        'desc' => $copy['desc'],
                        'price' => rand(1000, 5000),
                        // A seeded course is a course with places, so a fresh
                        // seed does not leave every card saying there is no
                        // limit. Like the price and the trainer, it is only
                        // written when the row is created: a capacity she has
                        // set by hand on a course survives a re-seed. Twenty is
                        // under Course::CAPACITY_MAX and far above the forty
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
                        'img' => $shelf.$j.'.png',
                    ]
                );

                // A database seeded before this copy existed still carries the
                // lorem ipsum paragraph. Replace it, but only where it is still
                // that paragraph: a description she has written herself is hers
                // and a re-seed must not overwrite it.
                if (strpos((string) $course->small_desc, 'Lorem Ipsum') === 0) {
                    $course->update([
                        'small_desc' => $copy['small_desc'],
                        'desc' => $copy['desc'],
                    ]);
                }
            }
        }
    }
}
