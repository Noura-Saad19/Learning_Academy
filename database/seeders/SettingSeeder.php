<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // firstOrCreate on the name, so seeding twice leaves one row. The site
        // reads the first row, so a second copy would be invisible anyway.
        Setting::firstOrCreate(['name' => 'Learning Academy'], [
            'logo' => 'logo.png',
            'favicon' => 'favicon.png',
            'city' => 'Giza, Egypt',
            'address' => '50 El-Nozha, Pyramids Gardens',
            'phone' => '012025325665',
            'work_hours' => 'Sun to Thu, 9am to 5pm',
            'email' => 'contact@learningacademy.test',
            'map' => '',
            'fb' => 'https://facebook.com',
            'twitter' => 'https://twitter.com',
            'insta' => 'https://instagram.com',
        ]);
    }
}
