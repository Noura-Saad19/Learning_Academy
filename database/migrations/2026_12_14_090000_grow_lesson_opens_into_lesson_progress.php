<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An open becomes progress: how far a student got, and whether they finished.
 *
 * The lessons change recorded that a student had opened a lesson, which is all
 * the course page needed to say "not opened yet". A certificate cannot be built
 * on that. It needs the student's own word that the lesson is done, and a
 * trainer needs to see how far somebody got before they stopped. Both facts are
 * the same row's story as the open, so they belong on the same row: one student,
 * one lesson.
 *
 * The table is renamed rather than left beside a second one, so there is one
 * place that answers "what has this student done with this lesson" and no way
 * for two answers to disagree.
 */
class GrowLessonOpensIntoLessonProgress extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::rename('lesson_opens', 'lesson_progress');

        Schema::table('lesson_progress', function (Blueprint $table) {
            // The deepest point a student reached in a video, and the length the
            // player said the file is. Both are what the player reported, so the
            // share is worked out when it is shown rather than stored: a replaced
            // file would leave a stored percentage describing the old one.
            $table->unsignedInteger('furthest_seconds')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();

            // The student's own word that the lesson is done, and when they said
            // it. Nothing infers this from a page view: a certificate is built on
            // this column, so one action writes it and nothing else does.
            $table->timestamp('completed_at')->nullable();

            // The trainer's two questions about a course: which lessons nobody
            // has opened, and which students have finished. Both are counted per
            // lesson, so the lesson is the index and the count is the payload.
            $table->index(['lesson_id', 'completed_at']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('lesson_progress', function (Blueprint $table) {
            $table->dropIndex(['lesson_id', 'completed_at']);
            $table->dropColumn(['furthest_seconds', 'duration_seconds', 'completed_at']);
        });

        Schema::rename('lesson_progress', 'lesson_opens');
    }
}
