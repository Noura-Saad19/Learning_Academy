<?php

namespace App\Services\Payments;

use App\Models\Course;
use App\Models\Payment;
use App\Services\WaitingList\WaitingList;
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

        $running = Payment::query()
            ->where('status', Payment::UNPAID)
            ->whereNull('expired_at')
            ->whereNotNull('hold_expires_at')
            ->where('hold_expires_at', '<=', $now)
            ->whereIn('course_student_id', function ($query) {
                $query->select('id')->from('course_student')->where('status', 'pending');
            });

        // Which payments are about to run out, read before they are marked: the
        // courses they were holding a place on are the ones that may now have a
        // place to offer the waiting list.
        $expiring = (clone $running)->get(['id', 'course_id']);

        if ($expiring->isEmpty()) {
            return 0;
        }

        // The same conditions again, so a payment that was settled between the
        // read above and this write is not expired by mistake.
        $expired = Payment::query()
            ->whereIn('id', $expiring->pluck('id'))
            ->where('status', Payment::UNPAID)
            ->whereNull('expired_at')
            ->update([
                'expired_at' => $now,
                'updated_at' => $now,
            ]);

        // Each place that came back is offered to the front of that course's
        // waiting list, before anybody browsing the site can take it.
        foreach ($expiring->pluck('course_id')->unique()->filter() as $courseId) {
            $course = Course::find($courseId);

            if ($course !== null) {
                app(WaitingList::class)->offerNextPlaces($course);
            }
        }

        return $expired;
    }
}
