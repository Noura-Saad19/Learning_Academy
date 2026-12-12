<?php

namespace App\Support;

use App\Models\Review;
use Illuminate\Support\Facades\DB;

/**
 * How many reviews are in each state.
 *
 * The sidebar badge and the moderation queue both report these numbers, so
 * they ask here instead of running a count of their own, the way the enrolment
 * requests do.
 */
class ReviewQueue
{
    /**
     * One row per state, plus the total under "all".
     *
     * @return array<string, int>
     */
    public static function counts(): array
    {
        $counts = DB::table('reviews')
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            Review::PENDING => (int) ($counts[Review::PENDING] ?? 0),
            Review::PUBLISHED => (int) ($counts[Review::PUBLISHED] ?? 0),
            Review::REJECTED => (int) ($counts[Review::REJECTED] ?? 0),
            'all' => (int) $counts->sum(),
        ];
    }

    /**
     * The number the sidebar badge shows.
     */
    public static function pendingCount(): int
    {
        return self::counts()[Review::PENDING];
    }
}
