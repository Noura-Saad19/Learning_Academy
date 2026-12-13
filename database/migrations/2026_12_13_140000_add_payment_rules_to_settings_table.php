<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddPaymentRulesToSettingsTable extends Migration
{
    /**
     * The payment rules the academy can change on the dashboard.
     *
     * The three columns are nullable on purpose: a value nobody has saved yet
     * falls back to the one configured in config/services.php, so an install
     * that never opens the settings page, and one that has no settings row at
     * all, keep behaving exactly as they did before these columns existed.
     */
    public function up()
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->string('currency', 3)->nullable()->after('insta');
            $table->unsignedSmallInteger('seat_hold_hours')->nullable()->after('currency');
            $table->unsignedSmallInteger('link_hours')->nullable()->after('seat_hold_hours');
        });
    }

    /**
     * Rolling back leaves the configured values in charge again.
     */
    public function down()
    {
        $columns = ['currency', 'seat_hold_hours', 'link_hours'];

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
