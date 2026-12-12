<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\Review;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

class ReviewFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Review::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'student_id' => Student::factory(),
            'course_id' => Course::factory(),
            'rating' => $this->faker->numberBetween(1, 5),
            'body' => $this->faker->sentence(12),
            'status' => Review::PENDING,
        ];
    }

    /**
     * A review the academy has published, so the public pages may show it.
     */
    public function published()
    {
        return $this->state(function () {
            return ['status' => Review::PUBLISHED];
        });
    }

    /**
     * A review the academy has turned down.
     */
    public function rejected()
    {
        return $this->state(function () {
            return ['status' => Review::REJECTED];
        });
    }
}
