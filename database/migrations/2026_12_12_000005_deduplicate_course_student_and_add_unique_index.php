<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DeduplicateCourseStudentAndAddUniqueIndex extends Migration
{
    /**
     * A student could ask for the same course more than once, because nothing
     * stopped a second row going in: the duplicate counted twice on the
     * dashboard and listed the same course twice on the student's own page.
     *
     * This keeps one row per student and course and then lets the database
     * enforce it.
     */
    public function up()
    {
        $duplicates = DB::table('course_student')
            ->select('student_id', 'course_id')
            ->groupBy('student_id', 'course_id')
            ->havingRaw('count(*) > 1')
            ->get();

        foreach ($duplicates as $pair) {
            $rows = DB::table('course_student')
                ->where('student_id', $pair->student_id)
                ->where('course_id', $pair->course_id)
                // The strongest decision wins: an approved row means the student
                // has the course, and a pending one still needs an answer, so a
                // rejection never survives beside either of them. Oldest first,
                // so the date kept is the day the request was first made.
                ->orderByRaw("case status when 'approve' then 0 when 'pending' then 1 else 2 end")
                ->orderBy('id')
                ->pluck('id');

            DB::table('course_student')->whereIn('id', $rows->slice(1)->all())->delete();
        }

        Schema::table('course_student', function (Blueprint $table) {
            $table->unique(['student_id', 'course_id']);
        });
    }

    /**
     * Dropping the index does not bring the merged rows back.
     */
    public function down()
    {
        Schema::table('course_student', function (Blueprint $table) {
            $table->dropUnique(['student_id', 'course_id']);
        });
    }
}
