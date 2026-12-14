<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Why a review was refused, in the academy's own words.
 *
 * A rejected review is closed to editing, and a student who cannot change
 * anything needs to know what to change next time. The reason is written by the
 * admin who refuses it, stored beside the decision, and shown to the student on
 * their own review and in the notice that tells them about it.
 *
 * Nullable on purpose: reviews refused before this column existed have no
 * reason, and the page says so rather than inventing one.
 */
class AddRejectionReasonToReviews extends Migration
{
    public function up()
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->string('rejection_reason', 500)->nullable()->after('status');
        });
    }

    public function down()
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropColumn('rejection_reason');
        });
    }
}
