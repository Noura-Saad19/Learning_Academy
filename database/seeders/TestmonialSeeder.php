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
        $desc = 'Lorem Ipsum has been the industrys standard dummy text ever since the 1500s,
            when an unknown printer took a galley of type and scrambled it to make a type specimen book.
            It has survived not only five centuries, but also the leap into electronic typesetting, remaining essentially unchanged.
            ';

        $testmonials = [
            ['name' => 'Chris Dawson', 'spec' => 'Frontend Web Developer ', 'img' => '1.png'],
            ['name' => 'Mark Sullivan', 'spec' => 'Backend Web Developer ', 'img' => '2.png'],
            ['name' => 'David Nolan', 'spec' => 'Doctor', 'img' => '3.png'],
        ];

        foreach ($testmonials as $testmonial) {
            Testmonial::updateOrCreate(
                ['name' => $testmonial['name']],
                ['spec' => $testmonial['spec'], 'desc' => $desc, 'img' => $testmonial['img']]
            );
        }
    }
}
