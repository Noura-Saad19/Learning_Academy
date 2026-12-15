<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The questions a course's students ask, and the answers they all read.
 *
 * A question hangs off the course, with an optional lesson tag: one place per
 * course, so a student does not have to guess which lesson page holds the answer
 * to a question about the course. The answer is public to the course's students
 * on purpose - there is no private thread between one student and a trainer.
 */
class CreateCourseQuestionsTable extends Migration
{
    public function up()
    {
        Schema::create('course_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->onDelete('cascade');
            // Null: a question about the course, not about one lesson.
            $table->foreignId('lesson_id')->nullable()->constrained('lessons')->onDelete('set null');
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
            $table->text('body');
            // Hidden from the course's students, by the trainer or an admin. The
            // row stays: hiding is not deleting, and the reason is kept.
            $table->timestamp('hidden_at')->nullable();
            $table->string('hidden_reason', 500)->nullable();
            $table->timestamps();

            $table->index(['course_id', 'hidden_at']);
        });

        Schema::create('course_answers', function (Blueprint $table) {
            $table->id();
            // One answer per question: the course reads one answer, not a pile.
            $table->foreignId('course_question_id')->unique()->constrained('course_questions')->onDelete('cascade');
            // The trainer of the course, or an admin moderating.
            $table->foreignId('trainer_id')->nullable()->constrained('trainers')->onDelete('set null');
            $table->foreignId('admin_id')->nullable()->constrained('admins')->onDelete('set null');
            $table->text('body');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('course_answers');
        Schema::dropIfExists('course_questions');
    }
}
