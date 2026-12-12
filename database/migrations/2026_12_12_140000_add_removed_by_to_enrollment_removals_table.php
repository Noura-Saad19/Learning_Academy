<?php

use App\Models\Admin;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Who ended an enrolment, in columns that can name either kind of person.
 *
 * enrollment_removals was written when only an admin could take a student off a
 * course, so admin_id said who did it and admin_username said what to print. A
 * trainer's roster removes enrolments too now, and a trainer has no admin row:
 * their name went into admin_username with admin_id left empty, so the id
 * column said "nobody" about a removal somebody made, and the name column said
 * "admin" about a trainer.
 *
 * Two things fix that. A polymorphic pair, removed_by_type and removed_by_id,
 * points at the admin or at the trainer, so the record names the person who
 * ended the enrolment. And the name column becomes removed_by_name: it is still
 * the copy of that person's name taken when the removal happened, which is what
 * the student's page prints, so the page reads without loading the account and
 * a deleted account leaves the record readable. The data in it is kept as it is.
 *
 * admin_id stays: every row written so far names its admin there, and the rows
 * that predate the pair are backfilled from it.
 */
class AddRemovedByToEnrollmentRemovalsTable extends Migration
{
    public function up()
    {
        // The name column first, so the columns added beside it sit next to
        // the name they belong with.
        $this->renameSnapshotColumn('admin_username', 'removed_by_name');

        Schema::table('enrollment_removals', function (Blueprint $table) {
            // The model that ended the enrolment, an admin or a trainer, and
            // its id. Both are null when the removal named nobody.
            $table->string('removed_by_type')->nullable()->after('removed_by_name');
            $table->unsignedBigInteger('removed_by_id')->nullable()->after('removed_by_type');

            // Read the history of one course, or one trainer's removals, from
            // the pair rather than from the admin columns.
            $table->index(['removed_by_type', 'removed_by_id']);
        });

        $this->backfill();
    }

    /**
     * Every row written so far was written by an admin, because no other area
     * could remove an enrolment: the admin it names is the person who did it.
     * A row that named no admin named nobody, and is left alone.
     *
     * One statement: the table holds one line per removal and a school writes a
     * few hundred a year, so there is nothing to page through.
     */
    public function backfill(): void
    {
        DB::table('enrollment_removals')
            ->whereNotNull('admin_id')
            ->update([
                'removed_by_type' => Admin::class,
                'removed_by_id' => DB::raw('admin_id'),
            ]);
    }

    /**
     * Rolling back puts the name column back, so nothing is lost from it. The
     * pair is dropped, and that is the only place a trainer removal says who
     * ended it: those rows keep the trainer's name in the snapshot and lose the
     * link to the trainer for good. An admin removal keeps its admin_id.
     */
    public function down()
    {
        $this->renameSnapshotColumn('removed_by_name', 'admin_username');

        if (DB::getDriverName() === 'sqlite') {
            // Laravel 8 sends dropIndex and dropColumn through DBAL on SQLite
            // even where native DDL exists, and this project does not install
            // DBAL, so the database does it. The index goes first: SQLite will
            // not drop a column one of its indexes names.
            if (version_compare(DB::selectOne('select sqlite_version() as version')->version, '3.35.0', '<')) {
                throw new RuntimeException('Rolling this migration back on SQLite needs SQLite 3.35 or later.');
            }

            DB::statement('drop index if exists enrollment_removals_removed_by_type_removed_by_id_index');
            DB::statement('alter table enrollment_removals drop column removed_by_type');
            DB::statement('alter table enrollment_removals drop column removed_by_id');

            return;
        }

        Schema::table('enrollment_removals', function (Blueprint $table) {
            $table->dropIndex(['removed_by_type', 'removed_by_id']);
            $table->dropColumn(['removed_by_type', 'removed_by_id']);
        });
    }

    /**
     * Rename a column in place, keeping its rows and its position.
     *
     * Laravel 8 sends a column rename through DBAL, which this project does not
     * install, so the database does it. MySQL and MariaDB of any version
     * understand CHANGE with the same definition the column already has, and
     * SQLite from 3.25 and PostgreSQL understand RENAME COLUMN.
     */
    private function renameSnapshotColumn(string $from, string $to): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('alter table enrollment_removals change '.$from.' '.$to.' varchar(255) null');

            return;
        }

        if (DB::getDriverName() === 'sqlite'
            && version_compare(DB::selectOne('select sqlite_version() as version')->version, '3.25.0', '<')) {
            throw new RuntimeException('Renaming a column on SQLite needs SQLite 3.25 or later.');
        }

        DB::statement('alter table enrollment_removals rename column '.$from.' to '.$to);
    }
}
