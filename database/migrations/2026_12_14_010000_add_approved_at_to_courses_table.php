<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddApprovedAtToCoursesTable extends Migration
{
    /**
     * Whether the academy has let this course out of the door.
     *
     * A trainer can write a course now, and a course nobody has approved must
     * not be on the catalogue or take a request. approved_at is that answer and
     * it is a third state beside live and archived: null means waiting, and
     * archived_at keeps its own meaning untouched, so a course can be waiting,
     * live or archived, and never two of them at once by accident.
     *
     * Every course that exists today was written by an admin and is already on
     * the site, so all of them are backfilled as approved.
     */
    public function up()
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->timestamp('approved_at')->nullable()->after('archived_at');
            $table->index('approved_at');
        });

        DB::table('courses')->whereNull('approved_at')->update(['approved_at' => now()]);
    }

    public function down()
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropIndex(['approved_at']);
            $table->dropColumn('approved_at');
        });
    }
}
