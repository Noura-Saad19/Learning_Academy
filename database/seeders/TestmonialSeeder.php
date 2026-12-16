<?php

namespace Database\Seeders;

use App\Models\Testmonial;
use Illuminate\Database\Seeder;

class TestmonialSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * updateOrCreate on the name, so seeding twice cannot add a second set of
     * testimonials. The one-time rename of the old Egyptian names is a
     * migration, not this seeder.
     *
     * @return void
     */
    public function run()
    {
        // Each quote is about the thing that person came for, so the three
        // read as three people rather than one paragraph three times. The site
        // used to be seeded with a lorem ipsum paragraph on all three.
        $testmonials = [
            [
                'name' => 'Chris Dawson',
                'spec' => 'Frontend Web Developer ',
                'img' => '1.png',
                'desc' => 'I had taught myself enough to be dangerous and nothing more. What helped was the order: the course did not let me jump ahead, so the parts I had skipped got fixed before I built on them.',
            ],
            [
                'name' => 'Mark Sullivan',
                'spec' => 'Backend Web Developer ',
                'img' => '2.png',
                'desc' => 'The lessons are short and each one ends with something that runs. I did one a day on the way to work and finished the course without ever feeling behind.',
            ],
            [
                'name' => 'David Nolan',
                'spec' => 'Doctor',
                'img' => '3.png',
                'desc' => 'The examination sequence was taught the way it is actually done, with the reason for the order rather than a list to memorise. That is the part I still use.',
            ],
        ];

        foreach ($testmonials as $testmonial) {
            Testmonial::updateOrCreate(
                ['name' => $testmonial['name']],
                ['spec' => $testmonial['spec'], 'desc' => $testmonial['desc'], 'img' => $testmonial['img']]
            );
        }
    }
}
