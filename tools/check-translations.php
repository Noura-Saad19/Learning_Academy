<?php

/**
 * Checks that every translation key the code asks for exists in every
 * language, and that the two languages carry the same set of keys.
 *
 *     php tools/check-translations.php
 *
 * It exits non-zero when something is missing, so it can be part of a release
 * check. A missing key is silent at runtime - Laravel prints the key itself,
 * which is how "admin.trainers.edit" ends up on a button.
 */

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$translator = app('translator');

$locales = ['en', 'ar'];

/**
 * Every translation key used in the application, with the file it came from.
 *
 * @return array<string, string>
 */
function usedKeys(): array
{
    $roots = [__DIR__.'/../app', __DIR__.'/../resources/views', __DIR__.'/../routes'];
    $keys = [];

    foreach ($roots as $root) {
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));

        foreach ($iterator as $file) {
            if (! $file->isFile() || ! preg_match('/\.(php|blade\.php)$/', $file->getFilename())) {
                continue;
            }

            $source = file_get_contents($file->getPathname());

            preg_match_all(
                "/(?:__|trans|trans_choice)\(\s*'([^']+)'/",
                $source,
                $matches
            );

            foreach ($matches[1] as $key) {
                $keys[$key] = str_replace(__DIR__.'/../', '', $file->getPathname());
            }
        }
    }

    return $keys;
}

/**
 * Every key a language file defines, flattened to dotted form.
 *
 * @return string[]
 */
function definedKeys(string $locale): array
{
    $keys = [];
    $directory = __DIR__.'/../resources/lang/'.$locale;

    foreach (glob($directory.'/*.php') as $file) {
        $group = basename($file, '.php');
        $lines = require $file;

        $walk = function (array $values, string $prefix) use (&$walk, &$keys) {
            foreach ($values as $key => $value) {
                $full = $prefix === '' ? $key : $prefix.'.'.$key;

                if (is_array($value)) {
                    $walk($value, $full);
                } else {
                    $keys[] = $full;
                }
            }
        };

        $walk($lines, $group);
    }

    return $keys;
}

$problems = 0;
$used = usedKeys();

foreach ($used as $key => $file) {
    foreach ($locales as $locale) {
        if (! $translator->has($key, $locale)) {
            $problems++;
            echo "MISSING {$locale}: {$key} (used in {$file})\n";
        }
    }
}

$defined = [];

foreach ($locales as $locale) {
    $defined[$locale] = definedKeys($locale);
}

foreach ($defined['en'] as $key) {
    if (! in_array($key, $defined['ar'], true)) {
        echo "ONLY EN: {$key}\n";
    }
}

foreach ($defined['ar'] as $key) {
    if (! in_array($key, $defined['en'], true)) {
        echo "ONLY AR: {$key}\n";
    }
}

echo "\n".count($used)." keys used, ".count($defined['en'])." defined in en, ".count($defined['ar'])." in ar\n";
echo $problems === 0 ? "No missing keys.\n" : "{$problems} missing key(s).\n";

exit($problems === 0 ? 0 : 1);
