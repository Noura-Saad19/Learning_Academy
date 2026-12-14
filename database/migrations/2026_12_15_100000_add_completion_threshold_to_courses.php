<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * How much of a lesson's video a student has to watch before they may say they
 * have finished it.
 *
 * The button was the student's own word and nothing else. Noura's decision is
 * that it should mean something on a lesson that has a video: the button is
 * refused until that much of the video has been watched. The number is per
 * course, because a five-minute lesson and a two-hour one are not the same
 * commitment, and 80 is the default: it leaves room for the tail of a video
 * (credits, an outro) and for a player that reports a second short of the
 * length, without letting a glance count as a watch.
 */
class AddCompletionThresholdToCourses extends Migration
{
    public function up()
    {
        Schema::table('courses', function (Blueprint $table) {
            // A percentage, 0 to 100. Zero means no threshold at all.
            $table->unsignedTinyInteger('completion_threshold')->default(80)->after('capacity');
        });
    }

    public function down()
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn('completion_threshold');
        });
    }
}
