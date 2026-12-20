<?php

namespace App\Console\Commands;

use App\Support\DemoBaseline;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Put a demo installation back to its starting state.
 *
 * A demo is open to strangers, so by the end of a week it holds their requests,
 * reviews and messages, the demo student may be enrolled on everything, and the
 * demo accounts may have had their passwords changed. This command empties what
 * a visitor can add, seeds the sample content again and deletes the pictures a
 * visitor uploaded. Code, .env and migrations are not touched, so it is safe to
 * run from the scheduler.
 *
 * Only files the application itself wrote are deleted. The uploader names every
 * file Str::uuid() plus its extension, so a name that matches that pattern is a
 * visitor's upload and nothing else. The pictures this repository ships in
 * public/uploads are named by hand, and they stay.
 */
class ResetDemo extends Command
{
    protected $signature = 'demo:reset';

    protected $description = 'Put the demo back: sample content, the demo accounts and their course, and no uploaded files';

    /**
     * Everything a visitor can add or change, and every account. Order does not
     * matter because the foreign key checks are off while they are emptied.
     */
    private const TABLES = [
        'lesson_progress',
        'course_answers',
        'course_questions',
        'lessons',
        'certificates',
        'coupon_redemptions',
        'coupons',
        'payment_link_events',
        'payment_refunds',
        'payments',
        'invoices',
        'enrollment_removals',
        'course_waiting_list',
        'course_student',
        'reviews',
        'message_replies',
        'messages',
        'notifications',
        'newsletters',
        'winback_emails',
        'audit_entries',
        'testmonials',
        'courses',
        'trainers',
        'trainer_permissions',
        'trainer_password_resets',
        'students',
        'admins',
        'settings',
        'site_contents',
        'categories',
        'rejection_reasons',
        'personal_access_tokens',
    ];

    public function handle(): int
    {
        if (! config('demo.enabled')) {
            $this->error('Demo mode is off. Set DEMO_MODE=true in the environment, then run this command again.');

            return 1;
        }

        // Emptying the demo and seeding it again is one step: either the demo
        // comes back complete or the previous demo is still there. TRUNCATE
        // cannot be part of that, because MySQL and MariaDB commit a TRUNCATE
        // implicitly - the transaction would end at the first table and a
        // seeding failure would leave the site empty, which is exactly what
        // happened on this installation: the reset deleted everything, the
        // seeder died on a dev-only package, and the demo was blank until
        // somebody reseeded it by hand. DELETE inside one transaction is the
        // same emptying with a way back.
        DB::transaction(function () {
            Schema::disableForeignKeyConstraints();

            try {
                foreach (self::TABLES as $table) {
                    if (Schema::hasTable($table)) {
                        DB::table($table)->delete();
                    }
                }
            } finally {
                Schema::enableForeignKeyConstraints();
            }

            // the accounts come back from the same seeders, with the passwords
            // and roles from config/demo.php, so a changed password cannot lock
            // it. They run inside this transaction: a seeder that fails rolls
            // the emptying back with it.
            $this->call('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true]);
        });

        // The demo has just been written from nothing, so what is here now is
        // what the demo is: record it, or the cleanup that runs between resets
        // would treat every seeded row as a visitor's and delete it.
        $recorded = DemoBaseline::capture();

        $files = $this->clearUploads();

        $this->info(sprintf(
            'Demo reset: %d categories, %d courses, %d trainers, %d students, %d uploaded files removed.',
            DB::table('categories')->count(),
            DB::table('courses')->count(),
            DB::table('trainers')->count(),
            DB::table('students')->count(),
            $files
        ));

        $this->line(sprintf('Recorded %d rows as the demo\'s own.', $recorded));

        return 0;
    }

    /**
     * The name the uploader gives every file it saves: a UUID and an extension.
     */
    private const UPLOADED_NAME = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\.[a-z0-9]+$/i';

    /**
     * Delete the files a visitor uploaded, and nothing else.
     *
     * The check is on the name, not on the folder: public/uploads also holds the
     * pictures this repository ships, in the root and in the course, trainer,
     * student and testimonial folders, and those must survive every run.
     */
    private function clearUploads(): int
    {
        $root = public_path('uploads');

        if (! File::isDirectory($root)) {
            return 0;
        }

        $removed = 0;

        foreach (File::allFiles($root) as $file) {
            if (! preg_match(self::UPLOADED_NAME, $file->getFilename())) {
                continue;
            }

            File::delete($file->getPathname());
            $removed++;
        }

        return $removed;
    }
}
