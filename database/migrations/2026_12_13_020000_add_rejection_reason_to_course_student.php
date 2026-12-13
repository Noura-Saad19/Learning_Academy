<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddRejectionReasonToCourseStudent extends Migration
{
    /**
     * Why a request was rejected, as the admin or the trainer gave it.
     *
     * Nullable on purpose: an approval has no reason, a rejection is allowed
     * to carry none, and every row written before this column existed keeps
     * its state. A reason picked from the short list is stored as its key
     * ("payment_window"), so the student reads it in their own language; a
     * reason somebody typed is stored as the sentence they wrote.
     */
    public function up()
    {
        Schema::table('course_student', function (Blueprint $table) {
            $table->string('rejection_reason', 255)->nullable()->after('status');
        });
    }

    /**
     * Dropping the column forgets why each rejected request was refused. The
     * decisions themselves stay: status is not touched.
     */
    public function down()
    {
        Schema::table('course_student', function (Blueprint $table) {
            $table->dropColumn('rejection_reason');
        });
    }
}
