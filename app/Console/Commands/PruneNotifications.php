<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Clear the notifications nobody needs to read again.
 *
 * Every notice the academy writes is a row per reader, and a working academy
 * writes them every day: a request, a decision, a removal, a review. Left
 * alone the table grows without end, and the bell's page reads a longer list
 * for no gain.
 *
 * Only read rows are ever deleted, and only once they are older than the
 * window. An unread row is somebody's work that has not been picked up yet, so
 * no age makes it safe to remove: an admin back from a month away still has to
 * find the request that arrived while they were gone.
 *
 * Ninety days is the window: a term's worth of history stays, and what is
 * older than a term is no longer news to anybody.
 */
class PruneNotifications extends Command
{
    protected $signature = 'academy:prune-notifications
                            {--days=90 : How many days of read notifications to keep}';

    protected $description = 'Delete read notifications older than the given number of days';

    public function handle(): int
    {
        $days = (int) $this->option('days');

        if ($days < 1) {
            $this->error('The window has to be at least one day.');

            return 1;
        }

        $cutoff = now()->subDays($days);

        $deleted = DB::table('notifications')
            ->whereNotNull('read_at')
            ->where('read_at', '<', $cutoff)
            ->delete();

        $this->info(sprintf(
            'Deleted %d read notification(s) older than %d days.',
            $deleted,
            $days
        ));

        return 0;
    }
}
