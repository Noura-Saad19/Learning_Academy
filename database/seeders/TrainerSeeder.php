<?php

namespace Database\Seeders;

use App\Models\Trainer;
use Illuminate\Database\Seeder;

class TrainerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        //another way for tinker
        Trainer::create([
            'name' => 'James Carter',
            'speciality' => 'Web Development',
            'img' => '1.png'
        ]);
        Trainer::create([
            'name' => 'Daniel Brooks',
            'speciality' => 'Web Development',
            'img' => '2.png'
        ]);
        Trainer::create([
            'name' => 'Robert Hayes',
            'speciality' => 'Dentist',
            'img' => '3.png'
        ]);
        Trainer::create([
            'name' => 'Michael Reed',
            'speciality' => 'Doctor',
            'img' => '4.png'
        ]);
        Trainer::create([
            'name' => 'Peter Whitfield',
            'speciality' => 'English Teacher',
            'img' => '5.png'
        ]);

    }
}
