<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The working hours in Arabic.
 *
 * The footer and the contact page print the hours on every page in both
 * languages, and the hours are free text the academy writes ("Sun - Thu, 9:00
 * AM - 5:00 PM"). There is nothing to translate them from: only the academy
 * knows what it wants Arabic visitors to read. So the row holds a second copy
 * the dashboard edits, and the pages pick the one for the language they are
 * rendering. Empty means "not written yet", and the English line stands in.
 */
class AddWorkHoursArToSettingsTable extends Migration
{
    public function up()
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->string('work_hours_ar', 100)->nullable()->after('work_hours');
        });
    }

    public function down()
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn('work_hours_ar');
        });
    }
}
