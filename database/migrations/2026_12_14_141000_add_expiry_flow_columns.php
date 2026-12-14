<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A request that lost its place, and the three settings the flow needs.
 *
 * course_student.expired_at says the row was closed because its link ran out,
 * as opposed to the academy answering it. It is what lets the same row be
 * brought back when the student asks again, without guessing from the words of
 * a rejection reason.
 *
 * settings.expiry_cap is the number of expiries the site allows a student per
 * course before it stops offering another link and leaves the decision to the
 * academy. Three by default.
 */
class AddExpiryFlowColumns extends Migration
{
    public function up()
    {
        Schema::table('course_student', function (Blueprint $table) {
            $table->timestamp('expired_at')->nullable()->after('status');
        });

        Schema::table('settings', function (Blueprint $table) {
            $table->unsignedSmallInteger('expiry_cap')->nullable()->after('link_hours');
        });
    }

    public function down()
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn('expiry_cap');
        });

        Schema::table('course_student', function (Blueprint $table) {
            $table->dropColumn('expired_at');
        });
    }
}
