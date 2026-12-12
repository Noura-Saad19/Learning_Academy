<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCapacityToCoursesTable extends Migration
{
    /**
     * How many students a course takes.
     *
     * Null means no limit, which is what every course had before this column
     * existed: an academy that has not said how many places a course has is
     * not quietly given one. A number is a real limit, and an approval that
     * would go past it is refused instead of adding a student the course
     * cannot teach.
     */
    public function up()
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->unsignedInteger('capacity')->nullable();
        });
    }

    /**
     * Dropping the column forgets every limit that was set. No enrolment is
     * lost: the roster lives in course_student, and a course without a
     * capacity takes every student who is approved.
     */
    public function down()
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn('capacity');
        });
    }
}
