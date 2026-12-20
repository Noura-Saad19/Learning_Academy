<?php

namespace App\Console\Commands;

use App\Support\DemoBaseline;
use Illuminate\Console\Command;

/**
 * Record what the demo is made of, once, so the cleanup can keep it.
 *
 * Run after the demo has been seeded and looks the way it should. From then on
 * `demo:clean` removes whatever a visitor adds and puts back whatever a visitor
 * changes, without touching the rows recorded here.
 */
class CaptureDemoBaseline extends Command
{
    protected $signature = 'demo:baseline {--fresh : Replace the copy already recorded}';

    protected $description = 'Record the demo\'s own rows, so the cleanup can keep them and remove everything else';

    public function handle(): int
    {
        if (! config('demo.enabled')) {
            $this->error('Demo mode is off. Set DEMO_MODE=true in the environment, then run this command again.');

            return 1;
        }

        if (DemoBaseline::exists() && ! $this->option('fresh')) {
            $this->warn('A copy is already recorded. Run with --fresh to replace it with what is here now.');

            return 0;
        }

        $rows = DemoBaseline::capture();

        $this->info(sprintf('Recorded %d rows across %d tables as the demo\'s own.', $rows, count(DemoBaseline::TABLES)));

        return 0;
    }
}
