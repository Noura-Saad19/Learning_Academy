<?php

namespace App\Console\Commands;

use App\Services\Payments\ReleaseExpiredHolds;
use Illuminate\Console\Command;

class ReleaseExpiredPaymentHolds extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'payments:release-expired';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Release the places held by unpaid enrolment requests whose hold has run out';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(ReleaseExpiredHolds $holds)
    {
        $released = $holds->handle();

        $this->info($released === 1
            ? '1 place was released.'
            : $released.' places were released.');

        return 0;
    }
}
