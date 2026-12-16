<?php

namespace Tests\Feature\Front;

use Tests\TestCase;

/**
 * Every stylesheet the site ships has to be one the browser can read to the end.
 *
 * One stray comment terminator in searchable-select.css silently dropped the
 * rule under it, and the panel that should have sat under its select took the
 * width of the page instead. Nothing in the suite noticed, because the page
 * still answered 200. These checks read the files the way a parser does.
 */
class StylesheetSyntaxTest extends TestCase
{
    /**
     * The stylesheets this project writes. Vendor bundles are left out: they
     * arrive minified from someone else and a complaint about one of them is
     * not a complaint anybody here can act on.
     *
     * @var array<int, string>
     */
    private const OWN_DIRECTORIES = ['public/css', 'public/front/css'];

    private const VENDOR = [
        'public/front/css/animate.css',
        'public/front/css/aos.css',
        'public/front/css/bootstrap.min.css',
        'public/front/css/font-awesome.min.css',
        'public/front/css/flaticon.css',
        'public/front/css/magnific-popup.css',
        'public/front/css/nice-select.css',
        'public/front/css/owl.carousel.min.css',
        'public/front/css/slick.css',
        'public/front/css/swiper.min.css',
        'public/front/css/themify-icons.css',
    ];

    public function test_every_stylesheet_is_read_to_the_end_without_a_stray_comment_close(): void
    {
        $files = $this->ownStylesheets();

        $this->assertNotEmpty($files, 'No stylesheets were found to check.');

        foreach ($files as $path) {
            $problems = $this->scan(file_get_contents(base_path($path)));

            $this->assertSame([], $problems, $path.' does not read as CSS:'
                ."\n  ".implode("\n  ", $problems));
        }
    }

    public function test_the_searchable_select_still_positions_its_own_list(): void
    {
        // The rules that were lost: without them the panel resolves against the
        // page and opens across the whole viewport instead of under its select.
        $css = file_get_contents(base_path('public/css/searchable-select.css'));

        $this->assertMatchesRegularExpression(
            '/\.searchable-select\s*\{[^}]*position:\s*relative/',
            $css,
            'The searchable select lost its positioning context.'
        );
        // The panel is the box that opens under the select: it carries the
        // positioning, and the search box and the list sit inside it.
        $this->assertMatchesRegularExpression(
            '/\.searchable-select__panel\s*\{[^}]*position:\s*absolute/',
            $css,
            'The searchable select panel is no longer positioned against its select.'
        );
    }

    /**
     * @return array<int, string> paths relative to the project root
     */
    private function ownStylesheets(): array
    {
        $paths = [];

        foreach (self::OWN_DIRECTORIES as $directory) {
            $root = base_path($directory);

            if (! is_dir($root)) {
                continue;
            }

            foreach (glob($root.'/*.css') ?: [] as $file) {
                $relative = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file);
                $relative = str_replace(DIRECTORY_SEPARATOR, '/', $relative);

                if (! in_array($relative, self::VENDOR, true)) {
                    $paths[] = $relative;
                }
            }
        }

        sort($paths);

        return $paths;
    }

    /**
     * Walk the file the way a parser does and report what a browser would throw
     * away: a comment terminator with no comment open, a comment left open at
     * the end of the file, and braces that do not balance.
     *
     * A comment that closes and is then followed by more words before the next
     * rule shows up here as a stray terminator further on, which is how the
     * duplicated opening comment in searchable-select.css broke a rule.
     *
     * @return array<int, string>
     */
    private function scan(string $css): array
    {
        $problems = [];
        $length = strlen($css);
        $inComment = false;
        $quote = null;
        $depth = 0;
        $line = 1;

        for ($i = 0; $i < $length; $i++) {
            $char = $css[$i];
            $next = $i + 1 < $length ? $css[$i + 1] : '';

            if ($char === "\n") {
                $line++;
            }

            if ($inComment) {
                if ($char === '*' && $next === '/') {
                    $inComment = false;
                    $i++;
                }

                continue;
            }

            if ($quote !== null) {
                if ($char === '\\') {
                    $i++;
                } elseif ($char === $quote) {
                    $quote = null;
                }

                continue;
            }

            if ($char === '/' && $next === '*') {
                $inComment = true;
                $i++;

                continue;
            }

            if ($char === '*' && $next === '/') {
                $before = trim(substr($css, max(0, $i - 60), min(60, $i)));
                $problems[] = 'line '.$line.': a comment closes here but none was open, after "'.$before.'"';
                $i++;

                continue;
            }

            if ($char === '"' || $char === "'") {
                $quote = $char;

                continue;
            }

            if ($char === '{') {
                $depth++;
            } elseif ($char === '}') {
                $depth--;

                if ($depth < 0) {
                    $problems[] = 'line '.$line.': a closing brace with no rule open';
                    $depth = 0;
                }
            }
        }

        if ($inComment) {
            $problems[] = 'the file ends inside a comment that was never closed';
        }

        if ($depth !== 0) {
            $problems[] = $depth.' rule(s) are left open at the end of the file';
        }

        return $problems;
    }
}
