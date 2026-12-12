<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The language an account reads the site in.
 *
 * It is nullable on purpose: an account that never chose one follows the
 * browser, and every existing row keeps working untouched.
 */
class AddLocaleToAdminsAndStudents extends Migration
{
    public function up()
    {
        Schema::table('admins', function (Blueprint $table) {
            $table->string('locale', 5)->nullable()->after('email');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->string('locale', 5)->nullable()->after('email');
        });
    }

    public function down()
    {
        Schema::table('admins', function (Blueprint $table) {
            $table->dropColumn('locale');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn('locale');
        });
    }
}
