<?php

use App\Services\MergeDuplicateStudents;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per email address, and an index to find it by.
 *
 * The code has always read students.email as if it held one row per address:
 * the public enrolment form looks a student up by it, registration picks up an
 * unverified row by it, and the password reset and the verification resend both
 * find their account by it. Nothing enforced that, so two requests arriving
 * together could both find nothing and both insert, leaving one person with two
 * rows and a login that took whichever came back first. Every one of those
 * lookups was also a full table scan, because the column had no index at all.
 *
 * The rows that already share an address are merged first, through the same
 * MergeDuplicateStudents the academy:duplicates command uses, because adding
 * the index over them fails on a real database. Merging moves what the extra
 * rows own - enrolments and reviews - to the row that stays, so nothing is
 * lost.
 *
 * The unique index is also the index those lookups need, so there is no second
 * one to add.
 */
class MakeStudentEmailsUnique extends Migration
{
    public function up(): void
    {
        app(MergeDuplicateStudents::class)->all();

        Schema::table('students', function (Blueprint $table) {
            $table->unique('email');
        });
    }

    /**
     * Dropping the index does not bring the merged rows back.
     */
    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropUnique(['email']);
        });
    }
}
