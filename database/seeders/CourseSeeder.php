<?php

namespace Database\Seeders;

use App\Models\Course;
use Faker\Provider\Lorem;
use Illuminate\Database\Seeder;

class CourseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $categories = [1 => 'Programming', 2 => 'Medical', 3 => 'English'];

        for ($i = 1; $i <= 3; $i++) {
            for ($j = 1; $j <= 6; $j++) {
                Course::create([
                    'category_id' => $i,
                    'trainer_id' => rand(1, 5),
                    'name' => $categories[$i].' Course '.$j,
                    // the seeded copy is written in English, so that is what the
                    // seeded courses are taught in
                    'language' => Course::DEFAULT_LANGUAGE,
                    'small_desc' => "Lorem Ipsum is simply dummy text of the printing and typesetting industry.",
                    'desc' => "Lorem Ipsum has been the industry's standard dummy text ever since the 1500s, when an unknown printer took a galley of type and scrambled it to make a type specimen book. It has survived not only five centuries, but also the leap into electronic typesetting, remaining essentially unchanged. It was popularised in the 1960s with the release of Letraset sheets containing Lorem Ipsum passages, and more recently with desktop publishing software like Aldus PageMaker including versions of Lorem Ipsum.",
                    'price' => rand(1000, 5000),
                    'img' => "$i$j.png",
                ]);
            }
        }
    }
}
