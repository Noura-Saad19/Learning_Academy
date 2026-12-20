<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // A request holds its place until the payment window runs out. The
        // window is checked here as well as when a page is read, so the place
        // goes back on its own even when nobody is looking at the request.
        $schedule->command('payments:release-expired')->everyFiveMinutes()->withoutOverlapping();

        // A pay link has its own, longer window than the place it pays for. When
        // it runs out there is no page left to open, so the student would never
        // find out from the site that the message in their inbox had stopped
        // working. Checked on the same cadence, and each payment is told once.
        $schedule->command('payments:expire-links')->everyFiveMinutes()->withoutOverlapping();

        // A waiting-list offer lasts a fixed number of hours. This closes the
        // ones that ran out and hands every free place to the front of its
        // queue, so a queue never stalls on somebody who stopped answering and
        // a place freed by a path that does not offer it is still picked up.
        $schedule->command('academy:offer-waiting-places')->everyFiveMinutes()->withoutOverlapping();
        // Both times are in the application's timezone, which is UTC in
        // config/app.php: 02:00 and 02:30 UTC are 04:00 and 04:30 in Cairo.
        //
        // Read notices are history; the bell only needs the recent ones, and a
        // row nobody has read is never touched because it is still somebody's
        // work. Ninety days is a term.
        $schedule->command('academy:prune-notifications --days=90')->dailyAt('02:00');

        // A demo is open to strangers, and a visitor may add and change
        // anything (see App\Http\Middleware\DemoWriteGuard), so what they leave
        // has to go again.
        //
        // The cleanup removes what visitors added and puts back what they
        // changed, and the demo's own rows keep their ids and their dates, so
        // the site looks the same after a run as before it and nobody is signed
        // out. Hourly is often enough that a visitor rarely meets the mess
        // somebody else left, and rare enough that a visitor's own session
        // survives a visit.
        //
        // demo:reset is deliberately not here and must not be put back: it
        // empties the database and seeds it again, so it changes every id, ends
        // every session and rewrites the dates on the site. It is the way back
        // when the copy the cleanup compares against has gone wrong, and it is
        // run by hand for that, at a moment when nobody is using the demo.
        //
        // Registered only when DEMO_MODE is on, so a real installation never
        // cleans itself.
        if (config('demo.enabled')) {
            $schedule->command('demo:clean')->hourly()->withoutOverlapping();
        }

        // An account that never confirmed its address cannot be signed in to.
        // Thirty days is generous next to a confirmation link that lasts a day,
        // and anything holding a request, a review or a removal is left alone.
        $schedule->command('academy:prune-unverified-students --days=30')->dailyAt('02:30');
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
