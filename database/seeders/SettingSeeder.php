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
        // One row and no more. The site reads the first row, so a second copy
        // would be invisible; and the name is something the admin edits now, so
        // looking the row up by name would add a second one after a rename.
        if (Setting::query()->exists()) {
            return;
        }

        Setting::create([
            'name' => 'Learning Academy',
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
