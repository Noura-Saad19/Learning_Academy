<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The dashboard's record of what admins did.
 *
 * One row per change: who made it, what kind of change it was, the record it
 * was made to, and the fields that moved with their values before and after.
 * The table is only ever written to: no column here says whether a row may be
 * edited, because nothing in the application edits or deletes one.
 *
 * The name of the admin and the name of the record are copied in as they were
 * at the time. The id columns are there to group and filter, but a deleted
 * account or a deleted course must not leave a row that says "somebody changed
 * something": the copies are what the page prints, and they keep printing it
 * after the account or the record has gone.
 *
 * changes is JSON rather than a text column so the page reads it back as the
 * field => [before, after] pairs it was written as. It is nullable: a change
 * that is its own description (publishing a review) has nothing to list.
 */
class CreateAuditEntriesTable extends Migration
{
    public function up()
    {
        Schema::create('audit_entries', function (Blueprint $table) {
            $table->id();

            // Who. Nullable because deleting an admin clears the id, while the
            // username beside it stays.
            $table->unsignedBigInteger('admin_id')->nullable();
            $table->string('admin_name')->nullable();

            // What kind of change, in the application's own words:
            // created, updated, deleted, archived, enrollment_approved, and so on.
            $table->string('action', 40);

            // What it was done to, and the name to print for it.
            $table->string('subject_type', 40)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('subject_label')->nullable();

            // Which fields moved, before and after. Null when the action says
            // everything there is to say.
            $table->json('changes')->nullable();

            // Where it came from, which is the first question asked about an
            // entry that looks wrong.
            $table->string('ip', 45)->nullable();

            // Written once and never changed, so there is no updated_at.
            $table->timestamp('created_at')->nullable();

            // No foreign key on admin_id on purpose: an entry has to outlive the
            // account it names, and that includes the entry written when the
            // account is deleted. admin_name is what the page prints, and it is
            // a copy for exactly this reason.
            $table->index('admin_id');
            $table->index('created_at');
            $table->index('action');
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('audit_entries');
    }
}
