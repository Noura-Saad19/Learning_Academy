<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * How many enrolment requests are in each state.
 *
 * The dashboard banner, the sidebar badge and the requests queue all report
 * this number, and they used to run their own copy of the same count, so a
 * change in one place could leave the three disagreeing. They ask here instead.
 */
class EnrollmentRequests
{
    /** A request nobody has answered yet. */
    public const PENDING = 'pending';

    /** The student has the course. */
    public const APPROVED = 'approve';

    /** The academy said no. */
    public const REJECTED = 'reject';

    /**
     * One row per state, plus the total under "all".
     *
     * @return array<string, int>
     */
    public static function counts(): array
    {
        $counts = DB::table('course_student')
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            self::PENDING => (int) ($counts[self::PENDING] ?? 0),
            self::APPROVED => (int) ($counts[self::APPROVED] ?? 0),
            self::REJECTED => (int) ($counts[self::REJECTED] ?? 0),
            'all' => (int) $counts->sum(),
        ];
    }

    /**
     * The number the sidebar badge shows.
     */
    public static function pendingCount(): int
    {
        return self::counts()[self::PENDING];
    }
}
