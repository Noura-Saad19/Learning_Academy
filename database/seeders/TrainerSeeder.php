<?php

namespace Database\Seeders;

use App\Models\Trainer;
use Illuminate\Database\Seeder;

class TrainerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * Safe to re-run: a trainer that is already there under its old Egyptian
     * name is renamed in place, so seeding a populated database does not add
     * a second set of trainers.
     *
     * @return void
     */
    public function run()
    {
        $trainers = [
            ['old' => 'Yahia srour', 'name' => 'James Carter', 'speciality' => 'Web Development', 'img' => '1.png'],
            ['old' => 'Mohamed Ahmed', 'name' => 'Daniel Brooks', 'speciality' => 'Web Development', 'img' => '2.png'],
            ['old' => 'Ahmed Ashraf', 'name' => 'Robert Hayes', 'speciality' => 'Dentist', 'img' => '3.png'],
            ['old' => 'Ahmed Fathy', 'name' => 'Michael Reed', 'speciality' => 'Doctor', 'img' => '4.png'],
            ['old' => 'Mourad Mostafa', 'name' => 'Peter Whitfield', 'speciality' => 'English Teacher', 'img' => '5.png'],
        ];

        foreach ($trainers as $trainer) {
            // Look for the row that is already there, under either its old or
            // its new name, so the id - and the courses that point at it - stay.
            $existing = Trainer::where('name', $trainer['old'])->first()
                ?: Trainer::where('name', $trainer['name'])->first();

            if ($existing) {
                $existing->update(['name' => $trainer['name']]);

                continue;
            }

            Trainer::create([
                'name' => $trainer['name'],
                'speciality' => $trainer['speciality'],
                'img' => $trainer['img'],
            ]);
        }
    }
}
