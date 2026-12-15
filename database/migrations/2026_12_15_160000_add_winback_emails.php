<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The nudge to a student who stopped opening their lessons, and the record of
 * who has already had it.
 *
 * The threshold is the academy's, in settings: a number of days of silence. The
 * record is one row per student per course, so the same student is never nudged
 * twice about the same course, whatever the command runs into.
 */
class AddWinbackEmails extends Migration
{
    public function up()
    {
        Schema::table('settings', function (Blueprint $table) {
            // 0 turns the nudge off; the default is a fortnight of silence.
            $table->unsignedSmallInteger('winback_days')->default(14)->after('expiry_cap');
        });

        Schema::create('winback_emails', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
            $table->foreignId('course_id')->constrained('courses')->onDelete('cascade');
            // The last time the student opened a lesson when the nudge went out:
            // what the decision was based on, kept beside the decision.
            $table->timestamp('last_seen_at')->nullable();
            // The row exists only when a mail went out, so its own timestamp is
            // the moment of sending, and the default says so.
            //
            // It is NOT NULL on purpose: a row with no sent_at would be a row
            // that says nothing, and "was this student nudged" has to have one
            // answer. The default is what MariaDB needs: a NOT NULL timestamp
            // with no default, sitting after another timestamp column, gets the
            // zero date, and NO_ZERO_DATE (on by default there) refuses the
            // table outright. SQLite accepted it, which is how it reached the
            // academy's machine.
            $table->timestamp('sent_at')->useCurrent();

            $table->timestamps();

            // One nudge per student per course, enforced by the database rather
            // than by remembering to check.
            $table->unique(['student_id', 'course_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('winback_emails');

        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn('winback_days');
        });
    }
}
