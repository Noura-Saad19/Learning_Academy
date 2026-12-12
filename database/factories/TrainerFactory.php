<?php

namespace Database\Factories;

use App\Models\Trainer;
use Illuminate\Database\Eloquent\Factories\Factory;

class TrainerFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Trainer::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'name' => $this->faker->name,
            'phone' => $this->faker->numerify('01#########'),
            'speciality' => $this->faker->words(2, true),
            // a name no tracked file carries: a test that deletes a trainer must
            // never remove one of the photos the project ships
            'img' => 'test-trainer.png',
        ];
    }
}
