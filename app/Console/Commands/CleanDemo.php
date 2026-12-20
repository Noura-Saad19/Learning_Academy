<?php

namespace App\Console\Commands;

use App\Support\DemoBaseline;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Take back what visitors added, and leave the demo exactly as it shipped.
 *
 * The demo is recorded once, by `demo:baseline`: every row it is made of, with
 * its id and its contents. This removes the rows that are not in that copy, puts
 * back the rows a visitor changed, and deletes the files a visitor uploaded -
 * then says nothing else and touches nothing else. The demo's own rows keep
 * their ids and their dates, so the site looks the same after a run as before
 * it and nobody is signed out; that is what makes it safe on a clock, every
 * hour, while people are using the demo.
 *
 * When the copy itself has gone wrong, `demo:reset` is the way back: it empties
 * the tables and seeds them again, and records the result as the new copy. It is
 * run by hand, never on a schedule.
 *
 * Safe to run while the site is live: it works in one transaction with the
 * foreign key checks off, and a failure rolls it back whole rather than leaving
 * the demo half cleaned.
 */
class CleanDemo extends Command
{
    protected $signature = 'demo:clean';

    protected $description = 'Remove what visitors added to the demo and put back what they changed';

    /**
     * The name the uploader gives every file it saves: a UUID and an extension.
     */
    private const UPLOADED_NAME = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\.[a-z0-9]+$/i';

    public function handle(): int
    {
        if (! config('demo.enabled')) {
            $this->error('Demo mode is off. Set DEMO_MODE=true in the environment, then run this command again.');

            return 1;
        }

        if (! DemoBaseline::exists()) {
            $this->error('No copy of the demo has been recorded, so there is nothing to compare against. Run demo:baseline first.');

            return 1;
        }

        $result = DemoBaseline::clean();
        $files = $this->clearUploads();

        $this->info(sprintf(
            'Demo cleaned: %d rows removed, %d put back, %d left as they were, %d uploaded files removed.',
            $result['deleted'],
            $result['restored'],
            $result['kept'],
            $files
        ));

        return 0;
    }

    /**
     * Delete the files a visitor uploaded, and nothing else.
     *
     * Both places the application writes to: public/uploads, which the pages
     * serve, and storage/app/lessons, which only the lesson route reads. The
     * check is on the name: the uploader names every file Str::uuid() plus its
     * extension, while the pictures this repository ships are named by hand.
     */
    private function clearUploads(): int
    {
        $removed = 0;

        foreach ([public_path('uploads'), storage_path('app/lessons')] as $root) {
            if (! File::isDirectory($root)) {
                continue;
            }

            foreach (File::allFiles($root) as $file) {
                if (! preg_match(self::UPLOADED_NAME, $file->getFilename())) {
                    continue;
                }

                File::delete($file->getPathname());
                $removed++;
            }
        }

        return $removed;
    }
}
