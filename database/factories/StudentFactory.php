<?php

namespace Database\Factories;

use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
///** @var \Illuminate\Database\Eloquent\Factory $factory*/
//use Faker\Generator as Faker;

class StudentFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Student::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'name' => $this->faker->name,
            'email' => $this->faker->email,
            'phone' => '010'.str_pad((string) $this->faker->numberBetween(0, 99999999), 8, '0', STR_PAD_LEFT),
        ];
    }
}


