<?php

namespace App\Console\Commands;

use App\Models\Course;
use App\Models\WaitingListEntry;
use App\Services\WaitingList\WaitingList;
use Illuminate\Console\Command;

/**
 * Close the offers that have run out, then offer every free place to the front
 * of its queue.
 *
 * The pages that free a place already offer it at the moment it happens. This
 * command is the net underneath them: a place freed by a path that does not ask
 * (an import, a fix run by hand, a future screen) still reaches the person who
 * has waited longest, and an offer nobody answered stops holding a place even
 * when nobody opens the page.
 */
class OfferWaitingPlaces extends Command
{
    protected $signature = 'academy:offer-waiting-places';

    protected $description = 'Lapse waiting-list offers that ran out and offer free places to the front of each queue';

    public function handle(WaitingList $list): int
    {
        $lapsed = $list->lapseExpired();

        // Only the courses that still have somebody waiting are worth a look.
        $courses = Course::whereIn(
            'id',
            WaitingListEntry::where('status', WaitingListEntry::WAITING)->select('course_id')
        )->get();

        $offered = 0;

        foreach ($courses as $course) {
            $offered += $list->offerNextPlaces($course);
        }

        $this->info(sprintf('%d offer(s) closed, %d offer(s) made.', $lapsed, $offered));

        return 0;
    }
}
