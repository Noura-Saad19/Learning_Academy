<?php

namespace App\Services\Payments;

use App\Models\Payment;
use Illuminate\Support\Carbon;

/**
 * Give back the places held by requests that were never paid for.
 *
 * A request holds its place for the window in the configuration. When the
 * window runs out the place goes back to the course and the payment is marked
 * expired - the request itself is left alone, so the student is not quietly
 * rejected and the academy can still answer it.
 *
 * Only a request that is still waiting can lose its hold. Once an admin has
 * approved a student the place is theirs, paid or not, and this never touches
 * it: money is the admin's to chase, not a reason to drop a confirmed student.
 */
class ReleaseExpiredHolds
{
    /**
     * @return int How many payments were marked expired by this run.
     */
    public function handle(?Carbon $now = null): int
    {
        $now = $now ?: now();

        return Payment::query()
            ->where('status', Payment::UNPAID)
            ->whereNull('expired_at')
            ->whereNotNull('hold_expires_at')
            ->where('hold_expires_at', '<=', $now)
            ->whereIn('course_student_id', function ($query) {
                $query->select('id')->from('course_student')->where('status', 'pending');
            })
            ->update([
                'expired_at' => $now,
                'updated_at' => $now,
            ]);
    }
}
