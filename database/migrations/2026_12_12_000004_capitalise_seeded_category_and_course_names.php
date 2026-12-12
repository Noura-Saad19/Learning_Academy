<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CapitaliseSeededCategoryAndCourseNames extends Migration
{
    /**
     * Old lowercase category name => the capitalised one the seeders write now.
     *
     * @var array
     */
    protected $categories = [
        'programming' => 'Programming',
        'medical' => 'Medical',
        'english' => 'English',
    ];

    /**
     * Run the migrations.
     *
     * One-time data fix for a database seeded before the labels were
     * capitalised. It runs once and is recorded in the migrations table, and on
     * a database that holds none of the old names it does nothing.
     *
     * @return void
     */
    public function up()
    {
        if (! Schema::hasTable('categories')) {
            return;
        }

        foreach ($this->categories as $old => $new) {
            DB::table('categories')->where('name', $old)->update([
                'name' => $new,
                'updated_at' => now(),
            ]);
        }

        if (! Schema::hasTable('courses')) {
            return;
        }

        // The seeded titles were "course num 1 category num 2". Name them after
        // their category instead, so every word starts with a capital letter.
        $number = 0;

        foreach ($this->categories as $new) {
            $number++;

            for ($position = 1; $position <= 6; $position++) {
                DB::table('courses')
                    ->where('name', "course num $number category num $position")
                    ->update(['name' => "$new Course $position", 'updated_at' => now()]);
            }
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasTable('courses')) {
            $number = 0;

            foreach ($this->categories as $new) {
                $number++;

                for ($position = 1; $position <= 6; $position++) {
                    DB::table('courses')
                        ->where('name', "$new Course $position")
                        ->update(['name' => "course num $number category num $position", 'updated_at' => now()]);
                }
            }
        }

        if (! Schema::hasTable('categories')) {
            return;
        }

        foreach ($this->categories as $old => $new) {
            DB::table('categories')->where('name', $new)->update([
                'name' => $old,
                'updated_at' => now(),
            ]);
        }
    }
}
