<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ArchiveCoursesAndStudentsAndLogEnrollmentRemovals extends Migration
{
    /**
     * A course with enrolments and a student with requests could not be
     * deleted, because the rows in course_student are the record of what was
     * asked for and what the student was told. Nothing could take such a
     * record out of the way without losing that history.
     *
     * Two things fix that. A course or a student can be archived: it leaves
     * the public site and the working lists but stays on record, and the
     * decision can be undone. And an admin can take one student off one
     * course, which does remove the course_student row, so the removal itself
     * is written down here, with who did it and when.
     */
    public function up()
    {
        Schema::table('courses', function (Blueprint $table) {
            // null means the course is live. A date means it was taken off the
            // public site that day, and can be put back.
            $table->timestamp('archived_at')->nullable();
        });

        Schema::table('students', function (Blueprint $table) {
            $table->timestamp('archived_at')->nullable();
        });

        Schema::create('enrollment_removals', function (Blueprint $table) {
            $table->id();

            // The student and the course can be deleted after the removal: an
            // emptied student is allowed to go, and a course with no
            // enrolments too. The id is then cleared, so the record keeps its
            // own copy of the names and stays readable.
            $table->foreignId('student_id')->nullable()->constrained('students')->onDelete('set null');
            $table->string('student_name')->nullable();
            $table->string('student_email')->nullable();

            $table->foreignId('course_id')->nullable()->constrained('courses')->onDelete('set null');
            $table->string('course_name')->nullable();

            // What the row said when it went: pending, approve or reject.
            $table->string('status_at_removal');

            $table->foreignId('admin_id')->nullable()->constrained('admins')->onDelete('set null');
            $table->string('admin_username')->nullable();

            $table->timestamp('removed_at');
            $table->timestamps();

            // The student page reads their own history, newest first.
            $table->index(['student_id', 'removed_at']);
        });
    }

    /**
     * Dropping the table loses the removals it recorded, and dropping the
     * columns forgets which records were archived.
     */
    public function down()
    {
        Schema::dropIfExists('enrollment_removals');

        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn('archived_at');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn('archived_at');
        });
    }
}
