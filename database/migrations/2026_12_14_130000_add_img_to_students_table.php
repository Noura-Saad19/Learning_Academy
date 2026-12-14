<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddImgToStudentsTable extends Migration
{
    /**
     * The student's photo, kept the way a trainer's photo is: a file under
     * public/uploads/students and its name in this column.
     *
     * Nullable with an empty default, because every account that existed
     * before the column has no photo, and an empty name reads as "no photo"
     * rather than as a file that was never written.
     */
    public function up()
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('img')->nullable()->default('')->after('phone');
        });
    }

    /**
     * Dropping the column forgets which file each student pointed at. No
     * account, request or payment is lost.
     */
    public function down()
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn('img');
        });
    }
}
