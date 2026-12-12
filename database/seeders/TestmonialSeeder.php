<?php

namespace Database\Seeders;

use App\Models\Testmonial;
use Illuminate\Database\Seeder;

class TestmonialSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * Safe to re-run: a testimonial that is already there under its old
     * Egyptian name is renamed in place, so seeding a populated database does
     * not add a second set of testimonials.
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
            ['old' => 'Ahmed Ali', 'name' => 'Chris Dawson', 'spec' => 'Frontend Web Developer ', 'desc' => $desc, 'img' => '1.png'],
            ['old' => 'Ahmed Ashraf', 'name' => 'Mark Sullivan', 'spec' => 'Backend Web Developer ', 'desc' => $desc, 'img' => '2.png'],
            ['old' => 'Osama Amgad', 'name' => 'David Nolan', 'spec' => 'Doctor', 'desc' => $desc, 'img' => '3.png'],
        ];

        foreach ($testmonials as $testmonial) {
            $existing = Testmonial::where('name', $testmonial['old'])->first()
                ?: Testmonial::where('name', $testmonial['name'])->first();

            if ($existing) {
                $existing->update(['name' => $testmonial['name']]);

                continue;
            }

            Testmonial::create([
                'name' => $testmonial['name'],
                'spec' => $testmonial['spec'],
                'desc' => $testmonial['desc'],
                'img' => $testmonial['img'],
            ]);
        }
    }
}
