<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RenameTrainersAndTestimonialsToForeignNames extends Migration
{
    /**
     * Old Egyptian name => new foreign name, for the rows the seeders created
     * before the site moved to foreign names.
     *
     * @var array
     */
    protected $trainers = [
        'Yahia srour' => 'James Carter',
        'Mohamed Ahmed' => 'Daniel Brooks',
        'Ahmed Ashraf' => 'Robert Hayes',
        'Ahmed Fathy' => 'Michael Reed',
        'Mourad Mostafa' => 'Peter Whitfield',
    ];

    /**
     * @var array
     */
    protected $testmonials = [
        'Ahmed Ali' => 'Chris Dawson',
        'Ahmed Ashraf' => 'Mark Sullivan',
        'Osama Amgad' => 'David Nolan',
    ];

    /**
     * Run the migrations.
     *
     * One-time data fix for a database that was seeded before the rename, so
     * it runs once and is recorded in the migrations table. On a database that
     * holds none of the old names it does nothing.
     *
     * @return void
     */
    public function up()
    {
        $this->rename('trainers', $this->trainers);
        $this->rename('testmonials', $this->testmonials);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        $this->rename('trainers', array_flip($this->trainers));
        $this->rename('testmonials', array_flip($this->testmonials));
    }

    /**
     * Rename the matching rows in place, so their ids - and the courses that
     * point at a trainer - stay as they are.
     *
     * @param  string  $table
     * @param  array  $names
     * @return void
     */
    protected function rename($table, array $names)
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        foreach ($names as $old => $new) {
            foreach (DB::table($table)->where('name', $old)->pluck('id') as $id) {
                // The seeders were already run against this database, so the
                // new name is taken. Move the courses over to that row and drop
                // the old one, instead of leaving two trainers with one name.
                $duplicate = DB::table($table)->where('name', $new)->where('id', '<>', $id)->first();

                if ($duplicate) {
                    if ($table === 'trainers' && Schema::hasTable('courses')) {
                        DB::table('courses')->where('trainer_id', $id)->update(['trainer_id' => $duplicate->id]);
                    }

                    DB::table($table)->where('id', $id)->delete();

                    continue;
                }

                DB::table($table)->where('id', $id)->update([
                    'name' => $new,
                    'updated_at' => now(),
                ]);
            }
        }
    }
}
