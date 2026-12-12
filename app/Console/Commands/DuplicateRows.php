<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Finds the rows that seeding the database more than once left behind, and
 * removes them if asked.
 *
 * The seeders used to create a new set of rows every time they ran, so a
 * database that was seeded twice holds two of everything: two Programming
 * categories, two "Programming Course 1" rows, two settings rows, and a second
 * batch of demo students. Enrolment rows were duplicated too, before the unique
 * index on (student_id, course_id) went in.
 *
 * The command only ever touches a row that has a twin. For every table it
 * groups the rows by the key that identifies one record (a category name, a
 * course name inside its category, an email) and keeps the oldest row of each
 * group, then points the children at the row that stays before deleting the
 * extra. A row with no twin is never deleted, whatever it looks like.
 *
 * Running it without --remove only reports, and the report is produced by
 * performing the work inside a transaction and rolling it back, so the numbers
 * shown are exactly the rows that a real run would delete.
 */
class DuplicateRows extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'academy:duplicates
                            {--remove : Delete the duplicate rows instead of only listing them}
                            {--force : Do not ask for confirmation}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Report the rows a repeated seed left behind, and remove them with --remove';

    /**
     * Tables that hold one record per key, and the key that identifies it.
     *
     * @var array<string, array<int, string>>
     */
    protected $leafTables = [
        'admins' => ['email'],
        'testmonials' => ['name'],
        'settings' => ['name'],
        'site_contents' => ['name'],
    ];

    public function handle()
    {
        $report = $this->inRolledBackTransaction(function () {
            return $this->deduplicate();
        });

        if (array_sum($report) === 0) {
            $this->info('No duplicate rows found. Nothing to do.');

            return 0;
        }

        $this->table(
            ['Table', 'Rows', 'What happens'],
            $this->summarise($report)
        );

        if (! $this->option('remove')) {
            $this->newLine();
            $this->line('Nothing was deleted. Run this again with --remove to delete exactly these rows.');

            return 0;
        }

        if (! $this->option('force') && ! $this->confirm('Delete these '.array_sum($report).' rows?')) {
            $this->line('Nothing was deleted.');

            return 0;
        }

        $deleted = DB::transaction(function () {
            return $this->deduplicate();
        });

        $this->newLine();
        $this->info('Removed '.array_sum($deleted).' duplicate rows.');

        return 0;
    }

    /**
     * Run the cleanup and throw the result away, so the report can be exact
     * without touching the database.
     *
     * @return array<string, int>
     */
    private function inRolledBackTransaction(callable $work): array
    {
        DB::beginTransaction();

        try {
            return $work();
        } finally {
            DB::rollBack();
        }
    }

    /**
     * The number of rows removed from each table.
     *
     * @return array<string, int>
     */
    private function deduplicate(): array
    {
        return [
            'categories' => $this->mergeCategories(),
            'trainers' => $this->mergeTrainers(),
            'courses' => $this->mergeCourses(),
            'students' => $this->mergeStudents(),
            'course_student' => $this->mergeEnrolments(),
            'admins' => $this->removeExtras('admins', ['email']),
            'testmonials' => $this->removeExtras('testmonials', ['name']),
            'settings' => $this->removeExtras('settings', ['name']),
            'site_contents' => $this->removeExtras('site_contents', ['name']),
        ];
    }

    /**
     * @return array<int, array{0: string, 1: string, 2: string}>
     */
    private function summarise(array $report): array
    {
        $notes = [
            'categories' => 'extra rows removed, their courses moved to the one that stays',
            'trainers' => 'extra rows removed, their courses moved to the one that stays',
            'courses' => 'extra rows removed, their enrolments moved to the one that stays',
            'students' => 'extra rows removed, their enrolments moved to the one that stays',
            'course_student' => 'second enrolment for the same student and course removed',
            'admins' => 'extra rows removed',
            'testmonials' => 'extra rows removed',
            'settings' => 'extra rows removed',
            'site_contents' => 'extra rows removed',
        ];

        $rows = [];

        foreach ($report as $table => $count) {
            if ($count > 0) {
                $rows[] = [$table, (string) $count, $notes[$table]];
            }
        }

        return $rows;
    }

    private function mergeCategories(): int
    {
        $removed = 0;

        foreach ($this->groups('categories', ['name']) as $group) {
            foreach ($group['remove'] as $id) {
                DB::table('courses')->where('category_id', $id)->update(['category_id' => $group['keep']]);
                DB::table('categories')->where('id', $id)->delete();
                $removed++;
            }
        }

        return $removed;
    }

    private function mergeTrainers(): int
    {
        $removed = 0;

        foreach ($this->groups('trainers', ['name']) as $group) {
            foreach ($group['remove'] as $id) {
                DB::table('courses')->where('trainer_id', $id)->update(['trainer_id' => $group['keep']]);
                DB::table('trainers')->where('id', $id)->delete();
                $removed++;
            }
        }

        return $removed;
    }

    private function mergeCourses(): int
    {
        $removed = 0;

        foreach ($this->groups('courses', ['category_id', 'name']) as $group) {
            foreach ($group['remove'] as $id) {
                $removed += $this->repointEnrolments('course_id', $id, $group['keep']);
                DB::table('courses')->where('id', $id)->delete();
                $removed++;
            }
        }

        return $removed;
    }

    private function mergeStudents(): int
    {
        $removed = 0;

        foreach ($this->groups('students', ['email']) as $group) {
            foreach ($group['remove'] as $id) {
                $removed += $this->repointEnrolments('student_id', $id, $group['keep']);
                DB::table('students')->where('id', $id)->delete();
                $removed++;
            }
        }

        return $removed;
    }

    /**
     * Two rows for the same student and course, which the unique index now
     * prevents but an older database can still hold.
     */
    private function mergeEnrolments(): int
    {
        $removed = 0;

        foreach ($this->groups('course_student', ['student_id', 'course_id']) as $group) {
            $rows = DB::table('course_student')->whereIn('id', array_merge([$group['keep']], $group['remove']))
                ->orderBy('id')
                ->get(['id', 'status']);

            $status = 'reject';

            foreach ($rows as $row) {
                $status = $this->stronger($status, $row->status);
            }

            DB::table('course_student')->where('id', $group['keep'])->update(['status' => $status]);

            foreach ($group['remove'] as $id) {
                DB::table('course_student')->where('id', $id)->delete();
                $removed++;
            }
        }

        return $removed;
    }

    /**
     * Move a student's enrolments from a course that is going away to the one
     * that stays, merging the two rows when the student is in both.
     */
    private function repointEnrolments(string $column, int $from, int $to): int
    {
        $other = $column === 'course_id' ? 'student_id' : 'course_id';
        $merged = 0;

        foreach (DB::table('course_student')->where($column, $from)->get() as $row) {
            $existing = DB::table('course_student')
                ->where($other, $row->$other)
                ->where($column, $to)
                ->first();

            if ($existing === null) {
                DB::table('course_student')->where('id', $row->id)->update([$column => $to]);

                continue;
            }

            DB::table('course_student')->where('id', $existing->id)->update([
                'status' => $this->stronger($existing->status, $row->status),
                'updated_at' => now(),
            ]);

            DB::table('course_student')->where('id', $row->id)->delete();
            $merged++;
        }

        return $merged;
    }

    /**
     * Remove every row that shares a key with an older row.
     */
    private function removeExtras(string $table, array $columns): int
    {
        $removed = 0;

        foreach ($this->groups($table, $columns) as $group) {
            foreach ($group['remove'] as $id) {
                DB::table($table)->where('id', $id)->delete();
                $removed++;
            }
        }

        return $removed;
    }

    /**
     * Groups of rows that share a key, each with the row that stays (the
     * oldest) and the rows that would go.
     *
     * @param  array<int, string>  $columns
     * @return array<int, array{keep: int, remove: array<int, int>}>
     */
    private function groups(string $table, array $columns): array
    {
        $keys = DB::table($table)
            ->select($columns)
            ->selectRaw('count(*) as total')
            ->groupBy($columns)
            ->havingRaw('count(*) > 1')
            ->get();

        $groups = [];

        foreach ($keys as $key) {
            $query = DB::table($table);

            foreach ($columns as $column) {
                $query->where($column, $key->$column);
            }

            $ids = $query->orderBy('id')->pluck('id')->all();

            $groups[] = [
                'keep' => array_shift($ids),
                'remove' => $ids,
            ];
        }

        return $groups;
    }

    /**
     * An approved enrolment beats one that is still waiting, which beats one
     * that was rejected.
     */
    private function stronger(string $current, string $candidate): string
    {
        $order = ['reject' => 0, 'pending' => 1, 'approve' => 2];

        return ($order[$candidate] ?? 0) > ($order[$current] ?? 0) ? $candidate : $current;
    }
}
