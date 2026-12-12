<?php

/**
 * Block until the database accepts a connection, then exit 0.
 *
 * `depends_on: condition: service_healthy` already covers a normal start. This
 * covers the rest: a database that is up but still initialising, a slow first
 * boot, or a container restarted against a database that is not there yet.
 * Give up rather than hang forever, so a broken setup fails loudly.
 */

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$connection = config('database.default');
$settings = config("database.connections.{$connection}");

if (($settings['driver'] ?? '') !== 'mysql') {
    echo "database: {$connection} needs no waiting\n";
    exit(0);
}

$dsn = sprintf(
    'mysql:host=%s;port=%s;dbname=%s',
    $settings['host'],
    $settings['port'],
    $settings['database']
);

$timeout = (int) (getenv('DB_WAIT_SECONDS') ?: 60);
$deadline = time() + $timeout;
$attempt = 0;

while (true) {
    $attempt++;

    try {
        new PDO($dsn, $settings['username'], $settings['password'], [PDO::ATTR_TIMEOUT => 3]);
        echo "database: ready after {$attempt} attempt(s)\n";
        exit(0);
    } catch (Throwable $error) {
        if (time() >= $deadline) {
            fwrite(STDERR, "database: gave up after {$timeout}s on {$dsn}: {$error->getMessage()}\n");
            exit(1);
        }

        echo "database: attempt {$attempt} failed ({$error->getMessage()}), retrying in 2s\n";
        sleep(2);
    }
}
