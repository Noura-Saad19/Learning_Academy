<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * What the demo shipped with, so a visitor's additions can be removed without
 * removing the demo itself.
 *
 * This keeps a copy of the rows the demo is made of - their ids and their
 * contents - and then removes only what came after. Rebuilding the demo from the
 * seeders instead would change every id, drop every session and rewrite the
 * timestamps visitors see ("3 days ago" becomes "0 seconds ago"), which is not
 * something a schedule should do to people who are using the site. That rebuild
 * exists as `demo:reset`, and it is run by hand for that reason: it is the way
 * back when the copy recorded here has itself gone wrong.
 *
 * Two things are recorded, because visitors do two kinds of damage. They add rows
 * (a request, a question, a message, a course of their own) and those are deleted.
 * And they change rows that were already there (they approve the demo student's
 * pending request, they settle a payment, they edit a setting) and those are put
 * back to the values in the copy. A table whose rows are not in the list is left
 * alone entirely: the demo's own migrations and code are not this command's
 * business.
 */
class DemoBaseline
{
    /**
     * The tables a visitor can write to, children before parents.
     *
     * The same list the hard reset empties, because a row a visitor can add is a
     * row the demo has to be able to take back. Order matters here, unlike there:
     * rows are deleted one table at a time with the foreign key checks on, so a
     * child has to go before the parent it points at.
     */
    public const TABLES = [
        'lesson_progress',
        'course_answers',
        'course_questions',
        'lessons',
        'certificates',
        'coupon_redemptions',
        'coupons',
        'payment_link_events',
        'payment_refunds',
        'payments',
        'invoices',
        'enrollment_removals',
        'course_waiting_list',
        'course_student',
        'reviews',
        'message_replies',
        'messages',
        'notifications',
        'newsletters',
        'winback_emails',
        'audit_entries',
        'testmonials',
        'courses',
        'trainers',
        'trainer_permissions',
        'trainer_password_resets',
        'students',
        'admins',
        'settings',
        'site_contents',
        'categories',
        'rejection_reasons',
        'personal_access_tokens',
    ];

    /**
     * Record the rows that are here now as the demo's own.
     *
     * @return int the number of rows recorded
     */
    public static function capture(): int
    {
        Schema::disableForeignKeyConstraints();

        try {
            // One transaction: the old copy is deleted and the new one written
            // together, so a failure half way leaves the copy that was there.
            DB::transaction(function () use (&$recorded) {
                DB::table('demo_baseline')->delete();

                $recorded = 0;

                foreach (self::TABLES as $table) {
                    if (! self::hasKeyColumn($table)) {
                        continue;
                    }

                    DB::table($table)->orderBy('id')->chunk(200, function ($rows) use ($table, &$recorded) {
                        $insert = [];

                        foreach ($rows as $row) {
                            $insert[] = [
                                'table_name' => $table,
                                'row_id' => (string) $row->id,
                                'payload' => json_encode($row),
                            ];
                        }

                        if ($insert !== []) {
                            DB::table('demo_baseline')->insert($insert);
                            $recorded += count($insert);
                        }
                    });
                }
            });

            return $recorded;
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    /**
     * Whether a baseline has been recorded. Without one, nothing may be deleted:
     * an empty copy would mean every row is a visitor's.
     */
    public static function exists(): bool
    {
        return Schema::hasTable('demo_baseline') && DB::table('demo_baseline')->exists();
    }

    /**
     * Remove what came after the copy and put back what was changed.
     *
     * @return array{deleted: int, restored: int, kept: int}
     */
    public static function clean(): array
    {
        $counts = ['deleted' => 0, 'restored' => 0, 'kept' => 0];

        // The checks are switched off outside the transaction on purpose: SQLite
        // ignores the pragma once a transaction is open, and the rows have to go
        // children first without it.
        Schema::disableForeignKeyConstraints();

        try {
            // One transaction, so a failure on the tenth table leaves the demo as
            // it was rather than half cleaned.
            DB::transaction(function () use (&$counts) {
                self::cleanTables($counts);
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        return $counts;
    }

    /**
     * Walk the tables and remove what is not in the copy.
     *
     * @param  array{deleted: int, restored: int, kept: int}  $counts
     */
    private static function cleanTables(array &$counts): void
    {
        $deleted = &$counts['deleted'];
        $restored = &$counts['restored'];
        $kept = &$counts['kept'];

        foreach (self::TABLES as $table) {
            if (! self::hasKeyColumn($table)) {
                continue;
            }

            $known = DB::table('demo_baseline')
                ->where('table_name', $table)
                ->pluck('payload', 'row_id');

            // rows the demo did not ship with. An empty copy means the demo
            // shipped none of this table, so everything in it is a visitor's.
            // compared as strings: an id is not a number. A UUID that starts
            // with a digit coerces to one in MySQL, so a row keyed by one was
            // deleted as a visitor's and written back as missing on the next
            // run, every run, which is what "1 removed, 1 put back" was.
            $ids = $known->keys()->map(fn ($id) => (string) $id)->all();

            $extra = $ids === []
                ? DB::table($table)->pluck('id')
                : DB::table($table)->whereNotIn('id', $ids)->pluck('id');

            foreach ($extra as $id) {
                DB::table($table)->where('id', $id)->delete();
                $deleted++;
            }

            // rows it shipped with, put back the way they were
            foreach ($known as $id => $payload) {
                $original = json_decode((string) $payload, true);

                if (! is_array($original)) {
                    continue;
                }

                $current = DB::table($table)->where('id', $id)->first();

                if ($current === null) {
                    DB::table($table)->insert($original);
                    $restored++;
                    continue;
                }

                // written whole rather than column by column: the copy is
                // the authority on what the row was, so it is stored again
                // whether or not it looks changed
                $drifted = false;

                foreach ($original as $column => $value) {
                    if ((string) ($current->{$column} ?? '') !== (string) ($value ?? '')) {
                        $drifted = true;
                        break;
                    }
                }

                DB::table($table)->where('id', $id)->update($original);

                if ($drifted) {
                    $restored++;
                } else {
                    $kept++;
                }
            }
        }
    }

    /**
     * Whether the table carries the id column every comparison here is made on.
     *
     * Laravel's password reset tables are keyed by the address and have no id:
     * their rows are short-lived tokens rather than something a demo has to take
     * back, and there is nothing stable to compare them against. They are
     * skipped, and so is any table added later without an id, rather than the
     * command failing on the live site the first time it runs.
     */
    private static function hasKeyColumn(string $table): bool
    {
        return Schema::hasTable($table) && Schema::hasColumn($table, 'id');
    }
}
