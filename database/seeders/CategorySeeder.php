<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // firstOrCreate on the name, so seeding twice cannot add a second set
        // of categories and every course keeps pointing at the same row.
        foreach (['Programming', 'Medical', 'English'] as $name) {
            Category::firstOrCreate(['name' => $name]);
        }
    }
}
