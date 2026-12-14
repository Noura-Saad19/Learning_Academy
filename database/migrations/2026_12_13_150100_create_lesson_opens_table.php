<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Which lessons a student has opened, and when they last did.
 *
 * The course page has to say what is still unopened, which is the one thing
 * about a student's own reading the page cannot work out from the lesson rows.
 * It is deliberately no more than that: a timestamp per student per lesson, not
 * a score, a percentage or a certificate. The row is created the first time the
 * lesson is opened and updated after that, so the table holds one row per pair
 * and cannot grow with every visit.
 */
class CreateLessonOpensTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('lesson_opens', function (Blueprint $table) {
            $table->id();

            // A student who leaves the academy, or a lesson that is deleted,
            // takes its own record with it: an open of something that is no
            // longer there says nothing.
            $table->unsignedBigInteger('student_id');
            $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
            $table->unsignedBigInteger('lesson_id');
            $table->foreign('lesson_id')->references('id')->on('lessons')->onDelete('cascade');

            $table->timestamp('first_opened_at')->nullable();
            $table->timestamp('last_opened_at')->nullable();

            $table->unique(['student_id', 'lesson_id']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('lesson_opens');
    }
}
