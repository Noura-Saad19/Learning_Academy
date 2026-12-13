<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Certificates: the paper a student gets for finishing a course, and the row
 * that makes it checkable by somebody who does not have an account here.
 *
 * A certificate records a moment, so it carries its own copy of the three facts
 * it certifies: the student's name, the course's title, and how many lessons the
 * course had when it was earned. A student who later corrects their name, or a
 * trainer who renames a course, must not silently rewrite a certificate that was
 * already handed out, and the page a verifier reads has to show the same words
 * the PDF shows.
 *
 * `serial` is the code printed on the paper. It is drawn at random rather than
 * counted up, because verification is open to anyone: a counter would let a
 * stranger walk the roll a number at a time.
 */
class CreateCertificatesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('certificates', function (Blueprint $table) {
            $table->id();

            // A student or a course that goes takes its certificates with it.
            // There is no soft delete here on purpose: a certificate that is no
            // longer the current one is kept, and one whose owner has gone has
            // nobody to show it to.
            $table->unsignedBigInteger('student_id');
            $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');

            $table->unsignedBigInteger('course_id');
            $table->foreign('course_id')->references('id')->on('courses')->onDelete('cascade');

            // The code on the paper, stored without its dashes. Unique, because
            // it is the only thing a verifier has to go on.
            $table->string('serial', 24)->unique();

            // What was certified, written once at issue and never read back from
            // the student or the course again.
            $table->string('student_name');
            $table->string('course_name');
            $table->unsignedInteger('lessons_count');

            $table->timestamp('issued_at');

            // The two ways a certificate stops being the current one, both kept
            // rather than deleted. A student who takes their last lesson back
            // withdraws it; a course that grows past it leaves it superseded by
            // the certificate for the longer course. Either way the row stays, so
            // a code that was printed once still answers honestly.
            $table->timestamp('withdrawn_at')->nullable();
            $table->timestamp('superseded_at')->nullable();

            $table->timestamps();

            // The two questions the pages ask: one student's certificates, and
            // one course's.
            $table->index(['student_id', 'course_id']);
            $table->index(['course_id', 'issued_at']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('certificates');
    }
}
