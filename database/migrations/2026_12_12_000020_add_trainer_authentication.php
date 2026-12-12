<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddTrainerAuthentication extends Migration
{
    public function up(): void
    {
        Schema::table('trainers', function (Blueprint $table) {
            $table->string('email', 191)->nullable()->unique();
            $table->string('password')->nullable();
            $table->rememberToken();
        });

        Schema::create('trainer_password_resets', function (Blueprint $table) {
            $table->string('email', 191)->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::table('course_student', function (Blueprint $table) {
            $table->index(['course_id', 'status'], 'course_student_course_status_index');
        });
    }

    public function down(): void
    {
        $sqlite = DB::getDriverName() === 'sqlite';
        if ($sqlite && version_compare(DB::selectOne('select sqlite_version() as version')->version, '3.35.0', '<')) {
            throw new RuntimeException('Rolling back trainer authentication requires SQLite 3.35 or later.');
        }

        Schema::table('course_student', function (Blueprint $table) {
            $table->dropIndex('course_student_course_status_index');
        });

        Schema::dropIfExists('trainer_password_resets');

        Schema::table('trainers', function (Blueprint $table) {
            $table->dropUnique('trainers_email_unique');
        });
        if ($sqlite) {
            // Laravel 8 uses DBAL for dropColumn on SQLite even when native DDL exists.
            foreach (['email', 'password', 'remember_token'] as $column) {
                DB::statement('alter table trainers drop column '.$column);
            }

            return;
        }
        Schema::table('trainers', function (Blueprint $table) {
            $table->dropColumn(['email', 'password', 'remember_token']);
        });
    }
}
