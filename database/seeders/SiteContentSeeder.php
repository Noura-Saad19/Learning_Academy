<?php

namespace Database\Seeders;

use App\Models\SiteContent;
use Illuminate\Database\Seeder;

class SiteContentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // firstOrCreate on the name, so seeding twice cannot add a second
        // banner row.
        SiteContent::firstOrCreate(['name' => 'banner'], [
            // The banner a visitor reads first. It describes what the site
            // actually does; nothing here claims a result or a statistic.
            'content' => json_encode([
                'title' => 'LEARNING ACADEMY, GIZA',
                'subtitle' => 'Choose a course. Request a place.',
                'desc' => 'Browse our courses by category, see who teaches each one and what it covers, and send a request when you find it. The academy reviews every request and emails you the answer.',
            ]),

        ]);
    }
}
