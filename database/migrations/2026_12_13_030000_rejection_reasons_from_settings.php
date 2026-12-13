<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RejectionReasonsFromSettings extends Migration
{
    /**
     * The reasons a request is refused for become rows an admin owns.
     *
     * Until now they were three strings in the code. They are a table now, in
     * both languages, in an order the admin sets, and the three that were in
     * the code are inserted here so an existing install keeps the reasons it
     * had and a fresh one is not empty.
     *
     * An enrolment keeps a snapshot of the reason as it was the day the
     * decision was taken (both languages) beside the row it came from, so
     * editing or deleting a reason later never rewrites what a student was
     * already told. The row itself is soft-deleted rather than removed, so a
     * reference to it still resolves.
     */
    public function up()
    {
        Schema::create('rejection_reasons', function (Blueprint $table) {
            $table->id();
            $table->string('text_en', 255);
            $table->string('text_ar', 255);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        $now = now();

        DB::table('rejection_reasons')->insert([
            ['text_en' => 'The payment was not made within the given time', 'text_ar' => 'لم يتم السداد خلال المدة المحددة', 'position' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['text_en' => 'The request details are incomplete', 'text_ar' => 'بيانات الطلب غير مكتملة', 'position' => 2, 'created_at' => $now, 'updated_at' => $now],
            ['text_en' => 'The course is full', 'text_ar' => 'الكورس مكتمل', 'position' => 3, 'created_at' => $now, 'updated_at' => $now],
        ]);

        Schema::table('course_student', function (Blueprint $table) {
            // The admin's decision: which reason, and what it said that day.
            $table->unsignedBigInteger('rejection_reason_id')->nullable()->after('rejection_reason');
            $table->string('rejection_reason_en', 255)->nullable()->after('rejection_reason_id');
            $table->string('rejection_reason_ar', 255)->nullable()->after('rejection_reason_en');

            // The trainer's report: who, when, what they suggest, and a note.
            $table->unsignedBigInteger('reported_by_trainer_id')->nullable();
            $table->string('reported_by_trainer_name')->nullable();
            $table->timestamp('reported_at')->nullable();
            $table->unsignedBigInteger('report_reason_id')->nullable();
            $table->string('report_reason_en', 255)->nullable();
            $table->string('report_reason_ar', 255)->nullable();
            $table->string('report_reason_text', 255)->nullable();
            $table->string('report_note', 500)->nullable();
        });

        // The three keys the code used to store become the rows above, with
        // their text kept exactly as the student would have read it.
        $keys = [
            'payment_window' => 1,
            'incomplete_details' => 2,
            'course_full' => 3,
        ];

        $reasons = DB::table('rejection_reasons')->orderBy('position')->get();

        foreach ($keys as $key => $index) {
            $reason = $reasons[$index - 1] ?? null;

            if ($reason === null) {
                continue;
            }

            DB::table('course_student')
                ->where('rejection_reason', $key)
                ->update([
                    'rejection_reason_id' => $reason->id,
                    'rejection_reason_en' => $reason->text_en,
                    'rejection_reason_ar' => $reason->text_ar,
                    'rejection_reason' => null,
                ]);
        }
    }

    /**
     * Rolling back removes the settings and trainer reports. Copy the English
     * snapshot to the original column so the prior release can still show a reason.
     */
    public function down()
    {
        DB::table('course_student')->whereNotNull('rejection_reason_en')->update([
            'rejection_reason' => DB::raw('rejection_reason_en'),
        ]);

        $columns = [
            'rejection_reason_id', 'rejection_reason_en', 'rejection_reason_ar',
            'reported_by_trainer_id', 'reported_by_trainer_name', 'reported_at', 'report_reason_id',
            'report_reason_en', 'report_reason_ar', 'report_reason_text', 'report_note',
        ];

        if (DB::connection()->getDriverName() === 'sqlite') {
            // SQLite 3.35+ supports this directly. Laravel 8's SQLite schema
            // builder otherwise calls Doctrine DBAL, which isn't installed.
            foreach ($columns as $column) {
                DB::statement('ALTER TABLE "course_student" DROP COLUMN "'.$column.'"');
            }
        } else {
            Schema::table('course_student', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }

        Schema::dropIfExists('rejection_reasons');
    }
}
