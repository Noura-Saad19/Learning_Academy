<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The queue in front of a full course.
 *
 * One row is one student's place in one course's queue, and it stays the same
 * row for as long as the student is in that queue: joining again after leaving,
 * or after an offer ran out, moves the row's joined_at instead of writing a
 * second one, so (course, student) is unique and nobody can hold two places in
 * the same queue.
 *
 * status is where the row stands. Only "waiting" and "offered" are in the
 * queue; "claimed" means the offer was taken and the enrolment exists, "lapsed"
 * that the offer ran out, and "left" that the student or the academy took the
 * row off the list. The order of the queue is joined_at and then id, so two
 * people who joined in the same second still have an order.
 */
class CreateCourseWaitingListTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('course_waiting_list', function (Blueprint $table) {
            $table->id();

            // A course or a student that is deleted takes its queue rows with
            // it: unlike an enrolment, a place in a queue is not the record of
            // a decision, and there is nothing to keep once either side is gone.
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();

            $table->string('status', 20)->default('waiting');
            $table->string('source', 20)->default('course_page');
            $table->timestamp('joined_at');
            $table->timestamp('offered_at')->nullable();
            $table->timestamp('offer_expires_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();

            // One place per student per course, whatever state the row is in.
            $table->unique(['course_id', 'student_id']);

            // The queue is read one way: this course, the people still in it,
            // the one who has waited longest first.
            $table->index(['course_id', 'status', 'joined_at']);

            // The sweep looks for offers that have run out across every course.
            $table->index(['status', 'offer_expires_at']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('course_waiting_list');
    }
}
