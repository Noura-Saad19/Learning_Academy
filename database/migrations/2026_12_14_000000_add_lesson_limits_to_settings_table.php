<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddLessonLimitsToSettingsTable extends Migration
{
    /**
     * The three limits a lesson upload is held to, owned by the academy.
     *
     * They were fixed in config/lessons.php, which meant a limit could only be
     * changed by editing a file on the server. They are columns now, edited on
     * the academy settings page beside the payment windows, and every one of
     * them is nullable on purpose: an install that has never saved one keeps
     * reading the configured value, so nothing about a fresh clone changes.
     */
    public function up()
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->unsignedInteger('lesson_video_max_mb')->nullable()->after('link_hours');
            $table->unsignedInteger('lesson_file_max_mb')->nullable()->after('lesson_video_max_mb');
            // A comma-separated list of extensions, lower case: "pdf, docx".
            $table->string('lesson_file_extensions', 255)->nullable()->after('lesson_file_max_mb');
        });
    }

    /**
     * Rolling back leaves the configured values in charge again.
     */
    public function down()
    {
        $columns = ['lesson_video_max_mb', 'lesson_file_max_mb', 'lesson_file_extensions'];

        if (DB::connection()->getDriverName() === 'sqlite') {
            // SQLite 3.35+ drops a column directly. Laravel 8's SQLite schema
            // builder otherwise calls Doctrine DBAL, which isn't installed.
            foreach ($columns as $column) {
                DB::statement('ALTER TABLE "settings" DROP COLUMN "'.$column.'"');
            }

            return;
        }

        Schema::table('settings', function (Blueprint $table) use ($columns) {
            $table->dropColumn($columns);
        });
    }
}
