<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The pictures the site shows when a course or a trainer has none of its own.
 *
 * A course row always carries a file name, but the name can be empty or point
 * at a file somebody deleted, and a trainer's photo is optional. The card that
 * draws either of them then had nothing to show: the image area disappeared and
 * the card came out a different height from the ones beside it.
 *
 * The academy's own defaults live in the settings row, next to the logo and the
 * favicon, so they can be changed from the dashboard without a deploy. Both are
 * nullable: an empty column means "use the file the project ships", which is
 * what a fresh install has.
 */
class AddDefaultImagesToSettings extends Migration
{
    public function up()
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->string('default_course_image')->nullable()->after('favicon');
            $table->string('default_trainer_image')->nullable()->after('default_course_image');
        });
    }

    public function down()
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn(['default_course_image', 'default_trainer_image']);
        });
    }
}
