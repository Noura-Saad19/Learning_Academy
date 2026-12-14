<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Course;
use App\Models\Trainer;
use Illuminate\Database\Eloquent\Factories\Factory;

class CourseFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Course::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'category_id' => Category::factory(),
            'trainer_id' => Trainer::factory(),
            'name' => $this->faker->words(3, true),
            'small_desc' => $this->faker->sentence,
            'desc' => $this->faker->paragraph,
            'price' => $this->faker->numberBetween(1000, 5000),
            // a name no tracked file carries: a test that deletes a course must
            // never remove one of the photos the project ships
            'img' => 'test-course.png',
            // A course a test makes is a course the academy has approved,
            // unless the test is about one that is still waiting.
            'approved_at' => now(),
        ];
    }
}
