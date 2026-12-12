<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One row per email address, and an index to find it by.
 *
 * The code has always read students.email as if it held one row per address:
 * the password reset, the verification resend and the account lookups all find
 * their student by it. Nothing enforced that, so two writes arriving together
 * could both find nothing and both insert, leaving one person with two rows and
 * a login that took whichever came back first. The column had no index either,
 * so every one of those lookups scanned the table.
 *
 * The unique index is also the index those lookups need, so there is no second
 * one to add.
 *
 * This migration deletes nothing and merges nothing. When the table already
 * holds an address more than once the index cannot go on, so the migration
 * stops before changing anything, lists the addresses it found with the rows
 * that hold them, and leaves the decision to the person running it. The
 * deliberate tool for that decision is `php artisan academy:duplicates`, which
 * reports what it would remove and only removes it with --remove; the migration
 * is then run again.
 */
class MakeStudentEmailsUnique extends Migration
{
    public function up(): void
    {
        $duplicates = $this->duplicateAddresses();

        if ($duplicates !== []) {
            throw new RuntimeException($this->refusal($duplicates));
        }

        Schema::table('students', function (Blueprint $table) {
            $table->unique('email');
        });
    }

    /**
     * The addresses that more than one row holds, with the ids holding them.
     *
     * Grouped the way the index compares them: MySQL ignores case and trailing
     * spaces, so a check taken from the exact string would pass a pair the index
     * then refuses, and the migration would fail with a database error instead
     * of a list.
     *
     * @return array<int, array{address: string, ids: array<int, int>}>
     */
    private function duplicateAddresses(): array
    {
        if (! Schema::hasTable('students')) {
            return [];
        }

        $addresses = DB::table('students')
            ->selectRaw('lower(trim(email)) as address')
            ->groupByRaw('lower(trim(email))')
            ->havingRaw('count(*) > 1')
            ->pluck('address');

        $duplicates = [];

        foreach ($addresses as $address) {
            $duplicates[] = [
                'address' => (string) $address,
                'ids' => DB::table('students')
                    ->whereRaw('lower(trim(email)) = ?', [$address])
                    ->orderBy('id')
                    ->pluck('id')
                    ->all(),
            ];
        }

        return $duplicates;
    }

    /**
     * What the person running the migration is told, and what to do about it.
     *
     * @param  array<int, array{address: string, ids: array<int, int>}>  $duplicates
     */
    private function refusal(array $duplicates): string
    {
        $lines = [
            'Nothing was changed. students.email holds '.count($duplicates).' address(es) more than once,',
            'so the unique index cannot be added yet. These are the rows:',
            '',
        ];

        foreach (array_slice($duplicates, 0, 20) as $duplicate) {
            $lines[] = '  '.$duplicate['address'].' - '.count($duplicate['ids']).' rows (ids '.implode(', ', $duplicate['ids']).')';
        }

        if (count($duplicates) > 20) {
            $lines[] = '  and '.(count($duplicates) - 20).' more';
        }

        $lines[] = '';
        $lines[] = 'Run `php artisan academy:duplicates` to see what merging them would do, then';
        $lines[] = '`php artisan academy:duplicates --remove` if that is what you want, and run this';
        $lines[] = 'migration again. Nothing is deleted by this migration.';

        return implode(PHP_EOL, $lines);
    }

    /**
     * Dropping the index does not touch a single row.
     */
    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropUnique(['email']);
        });
    }
}
