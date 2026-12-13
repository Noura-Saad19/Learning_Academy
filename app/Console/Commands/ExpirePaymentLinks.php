<?php

namespace App\Console\Commands;

use App\Services\Payments\ExpirePayLinks;
use Illuminate\Console\Command;

class ExpirePaymentLinks extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'payments:expire-links';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Tell the students whose pay link has expired while the money is still owed';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(ExpirePayLinks $links)
    {
        $told = $links->handle();

        $this->info($told === 1
            ? '1 student was told their pay link has expired.'
            : $told.' students were told their pay link has expired.');

        return 0;
    }
}
