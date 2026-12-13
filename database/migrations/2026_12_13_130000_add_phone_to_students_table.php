<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPhoneToStudentsTable extends Migration
{
    /**
     * A mobile number for the student.
     *
     * Nullable, because every account that existed before this column has
     * none and must keep working. The registration form asks for it, an admin
     * can fill it in later on the student's page, and the payment falls back
     * to the academy's own number for an account that still has none.
     */
    public function up()
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('phone', 20)->nullable();
        });
    }

    /**
     * Dropping the column forgets the numbers that were entered. No account,
     * request or payment is lost.
     */
    public function down()
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn('phone');
        });
    }
}
