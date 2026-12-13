<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Folds the rows that hold one email address into the one that keeps it.
 *
 * Seeding the database more than once used to leave a second batch of demo
 * students behind, and the enrolment form wrote a new row whenever its lookup
 * found nothing, so two rows can share an address. The students table has
 * always been read as if it held one row per address - the enrolment form, the
 * registration pickup, the password reset and the verification resend all find
 * their account by it - so the duplicates have to go before the unique index
 * that says so can be added.
 *
 * What the removed rows own is moved to the one that stays: enrolments, and
 * reviews, which the foreign key would otherwise delete along with the row.
 * The removal history keeps its own name snapshot and has its student_id set
 * null by the foreign key, so it still reads correctly afterwards.
 */
class MergeDuplicateStudents
{
    /**
     * Merge every group of rows that share an address.
     *
     * @return array<int, int> the ids of the rows that were removed
     */
    public function all(): array
    {
        if (! Schema::hasTable('students')) {
            return [];
        }

        $removed = [];

        foreach ($this->addresses() as $address) {
            $ids = DB::table('students')
                ->whereRaw('lower(trim(email)) = ?', [$address])
                ->orderBy('id')
                ->pluck('id')
                ->all();

            if (count($ids) < 2) {
                continue;
            }

            $keep = $this->keeper($ids);

            foreach ($ids as $id) {
                if ($id === $keep) {
                    continue;
                }

                $this->moveEnrolments($id, $keep);
                $this->moveReviews($id, $keep);

                DB::table('students')->where('id', $id)->delete();

                $removed[] = $id;
            }
        }

        return $removed;
    }

    /**
     * The addresses that more than one row holds.
     *
     * Grouped the way the index compares them: MySQL ignores case and trailing
     * spaces, so a group taken from the exact string would leave two rows the
     * index still refuses and the migration would stop halfway.
     *
     * @return array<int, string>
     */
    private function addresses(): array
    {
        return DB::table('students')
            ->selectRaw('lower(trim(email)) as address')
            ->groupByRaw('lower(trim(email))')
            ->havingRaw('count(*) > 1')
            ->pluck('address')
            ->all();
    }

    /**
     * Which row of a set keeps the address.
     *
     * The one somebody can sign in to comes first: a row with no password is a
     * request the enrolment form left behind, and keeping the oldest row
     * instead would delete the account the person actually uses. Then the row
     * with more of the student's history on it, and the oldest row to break a
     * tie.
     *
     * @param  array<int, int>  $ids
     */
    private function keeper(array $ids): int
    {
        $best = $ids[0];
        $bestScore = null;

        foreach ($ids as $id) {
            $row = DB::table('students')->where('id', $id)->first(['id', 'password']);

            $score = [
                $row !== null && $row->password !== null ? 1 : 0,
                DB::table('course_student')->where('student_id', $id)->count(),
                Schema::hasTable('reviews') ? DB::table('reviews')->where('student_id', $id)->count() : 0,
            ];

            if ($bestScore === null || $score > $bestScore) {
                $best = $id;
                $bestScore = $score;
            }
        }

        return $best;
    }

    /**
     * Hand one row's enrolments to another, never writing two rows for the same
     * student and course.
     */
    private function moveEnrolments(int $from, int $to): void
    {
        foreach (DB::table('course_student')->where('student_id', $from)->get() as $row) {
            $kept = DB::table('course_student')
                ->where('student_id', $to)
                ->where('course_id', $row->course_id)
                ->first();

            if ($kept === null) {
                DB::table('course_student')->where('id', $row->id)->update(['student_id' => $to]);

                continue;
            }

            // Both rows asked for the same course. The stronger answer wins,
            // the same order the enrolment duplicates are merged in.
            if ($this->rank($row->status) > $this->rank($kept->status)) {
                DB::table('course_student')->where('id', $kept->id)->update([
                    'status' => $row->status,
                    'updated_at' => $row->updated_at,
                ]);
            }

            DB::table('course_student')->where('id', $row->id)->delete();
        }
    }

    /**
     * Hand one row's reviews to another, keeping a published one over a draft.
     */
    private function moveReviews(int $from, int $to): void
    {
        if (! Schema::hasTable('reviews')) {
            return;
        }

        foreach (DB::table('reviews')->where('student_id', $from)->get() as $row) {
            $kept = DB::table('reviews')
                ->where('student_id', $to)
                ->where('course_id', $row->course_id)
                ->first();

            if ($kept === null) {
                DB::table('reviews')->where('id', $row->id)->update(['student_id' => $to]);

                continue;
            }

            if ($kept->status !== 'published' && $row->status === 'published') {
                DB::table('reviews')->where('id', $kept->id)->update([
                    'status' => $row->status,
                    'rating' => $row->rating,
                    'body' => $row->body,
                    'updated_at' => $row->updated_at,
                ]);
            }

            DB::table('reviews')->where('id', $row->id)->delete();
        }
    }

    /**
     * An approved enrolment outranks one that is still waiting, which outranks
     * one that was rejected.
     */
    private function rank(string $status): int
    {
        $order = ['reject' => 0, 'pending' => 1, 'approve' => 2];

        return $order[$status] ?? 0;
    }
}
