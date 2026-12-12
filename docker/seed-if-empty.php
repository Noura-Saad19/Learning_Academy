<?php

/**
 * Load the demo fixtures once, the first time the container starts.
 *
 * `php artisan migrate --seed` cannot be used on every start: the seeders
 * insert rows, so a restart would run them against a database that already has
 * them. This runs the same DatabaseSeeder only while there is no admin record,
 * which is exactly the state of a freshly migrated database.
 */

require __DIR__.'/../vendor/autoload.php';

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

if (DB::table('admins')->exists()) {
    echo "seed: demo data already present, nothing to do\n";
    exit(0);
}

echo "seed: loading the demo fixtures\n";
Artisan::call('db:seed', ['--force' => true]);
echo Artisan::output();
