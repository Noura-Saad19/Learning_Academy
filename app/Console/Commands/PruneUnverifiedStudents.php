<?php

namespace App\Console\Commands;

use App\Models\Student;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Remove the accounts that were made and never confirmed.
 *
 * Registering creates a student row before the address is proven, and the
 * confirmation link dies after a day. An address that was never confirmed is
 * therefore an account nobody can sign in to, holding an address that may not
 * belong to the person who typed it. Keeping those rows forever costs nothing
 * visible and leaves the academy holding personal data it has no use for.
 *
 * What is never removed is a row with history: a request for a place, an
 * approval, a review, or a removal the academy recorded. That is a person's
 * record, not a leftover, and deciding what happens to it is the academy's
 * decision, not a cleanup step. Those rows are counted and reported instead.
 *
 * Thirty days is the window, and it is deliberately generous: the verification
 * link itself lasts one day, so anybody who intended to confirm has had thirty
 * chances to ask for a new one.
 */
class PruneUnverifiedStudents extends Command
{
    protected $signature = 'academy:prune-unverified-students
                            {--days=30 : How old an unconfirmed account has to be before it is removed}';

    protected $description = 'Delete unconfirmed student accounts older than the given number of days that hold no history';

    public function handle(): int
    {
        $days = (int) $this->option('days');

        if ($days < 1) {
            $this->error('The window has to be at least one day.');

            return 1;
        }

        $cutoff = now()->subDays($days);

        $candidates = Student::whereNull('email_verified_at')
            ->where('created_at', '<', $cutoff)
            ->orderBy('id')
            ->get(['id', 'name', 'email']);

        $deleted = 0;
        $kept = 0;

        foreach ($candidates as $student) {
            if ($this->holdsHistory($student->id)) {
                $kept++;

                continue;
            }

            DB::transaction(function () use ($student) {
                // The notices follow the account: a row pointing at a student
                // who no longer exists is a row nobody can read.
                DB::table('notifications')
                    ->where('notifiable_type', Student::class)
                    ->where('notifiable_id', $student->id)
                    ->delete();

                Student::whereKey($student->id)->delete();
            });

            $deleted++;
        }

        $this->info(sprintf(
            'Deleted %d unconfirmed account(s) older than %d days.',
            $deleted,
            $days
        ));

        if ($kept > 0) {
            $this->line(sprintf(
                'Left %d unconfirmed account(s) in place because they hold a request, a review or a removal record.',
                $kept
            ));
        }

        return 0;
    }

    /**
     * Whether this student holds anything the academy has to keep: a row on a
     * course, a review they wrote, or a removal it recorded.
     */
    private function holdsHistory(int $studentId): bool
    {
        return DB::table('course_student')->where('student_id', $studentId)->exists()
            || DB::table('reviews')->where('student_id', $studentId)->exists()
            || DB::table('enrollment_removals')->where('student_id', $studentId)->exists();
    }
}
