<?php

namespace Database\Seeders;

use App\Models\Trainer;
use Illuminate\Database\Seeder;

class TrainerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * updateOrCreate on the name, so seeding twice cannot add a second set of
     * trainers. The one-time rename of the old Egyptian names is a migration,
     * not this seeder.
     *
     * @return void
     */
    public function run()
    {
        $trainers = [
            ['name' => 'James Carter', 'speciality' => 'Web Development', 'img' => '1.png'],
            ['name' => 'Daniel Brooks', 'speciality' => 'Web Development', 'img' => '2.png'],
            ['name' => 'Robert Hayes', 'speciality' => 'Dentist', 'img' => '3.png'],
            ['name' => 'Michael Reed', 'speciality' => 'Doctor', 'img' => '4.png'],
            ['name' => 'Peter Whitfield', 'speciality' => 'English Teacher', 'img' => '5.png'],
        ];

        foreach ($trainers as $trainer) {
            Trainer::updateOrCreate(
                ['name' => $trainer['name']],
                ['speciality' => $trainer['speciality'], 'img' => $trainer['img']]
            );
        }
    }
}
