<?php

/**
 * Builds the right-to-left stylesheets from the left-to-right ones.
 *
 * The templates were written for a left-to-right page and hard-code a
 * direction in about two hundred places: floats, paddings, borders on one
 * side, absolutely positioned decorations, and the same rules again inside
 * the responsive breakpoints. Rather than hand-copying those into a second
 * file (where they drift the moment the original changes), this reads each
 * stylesheet and writes a mirrored copy of every directional declaration,
 * breakpoints included.
 *
 * Run it after changing a stylesheet:
 *
 *     php tools/build-rtl-css.php
 *
 * The generated files are committed, so the site never runs this at request
 * time. The few things a mirror cannot decide on its own (a background
 * position, a carousel that must keep moving left to right) are handled by
 * hand in the overrides file that loads after this one.
 */

$sources = [
    'public/front/css/style.css' => 'public/front/css/rtl.css',
    'public/admin/css/admin.css' => 'public/admin/css/admin-rtl.css',
    'public/admin/css/profile.css' => 'public/admin/css/profile-rtl.css',
    'public/admin/css/login.css' => 'public/admin/css/login-rtl.css',
    'public/trainer-assets/workspace.css' => 'public/trainer-assets/workspace-rtl.css',
];

/**
 * Properties whose left side becomes the right side, and the other way round.
 */
$swapProperties = [
    'left' => 'right',
    'right' => 'left',
    'float' => 'float',
    'clear' => 'clear',
    'text-align' => 'text-align',
    'padding-left' => 'padding-right',
    'padding-right' => 'padding-left',
    'margin-left' => 'margin-right',
    'margin-right' => 'margin-left',
    'border-left' => 'border-right',
    'border-right' => 'border-left',
    'border-left-color' => 'border-right-color',
    'border-right-color' => 'border-left-color',
    'border-left-width' => 'border-right-width',
    'border-right-width' => 'border-left-width',
    'border-left-style' => 'border-right-style',
    'border-right-style' => 'border-left-style',
    'border-top-left-radius' => 'border-top-right-radius',
    'border-top-right-radius' => 'border-top-left-radius',
    'border-bottom-left-radius' => 'border-bottom-right-radius',
    'border-bottom-right-radius' => 'border-bottom-left-radius',
    'transform-origin' => 'transform-origin',
];

/**
 * Shorthands where the second and the fourth value are the left and the right
 * side, so the pair swaps places.
 */
$swapShorthands = ['padding', 'margin', 'border-width', 'border-radius', 'inset'];

/**
 * Properties that keep their name and carry the side in the value instead.
 */
$keywordSwap = ['left' => 'right', 'right' => 'left'];

/**
 * Turns one declaration into the same declaration seen from the other side.
 */
function mirrorDeclaration(string $property, string $value, array $swapProperties, array $keywordSwap): ?string
{
    $mirroredProperty = $swapProperties[$property];

    if ($mirroredProperty === $property) {
        $parts = preg_split('/\s+/', $value);

        foreach ($parts as $index => $part) {
            $lower = strtolower($part);

            if (isset($keywordSwap[$lower])) {
                $parts[$index] = $keywordSwap[$lower];
            }
        }

        $value = implode(' ', $parts);
    }

    $declaration = $mirroredProperty.': '.$value;

    // A declaration that reads the same from both sides is already covered by
    // the original stylesheet.
    return $declaration === $property.': '.preg_replace('/\s+/', ' ', trim($value)) ? null : $declaration;
}

/**
 * Mirrors every rule in a stylesheet, descending into @media blocks so the
 * responsive rules are mirrored too.
 *
 * @return string[]
 */
function mirrorRules(string $css, array $swapProperties, array $swapShorthands, array $keywordSwap, string $indent = ''): array
{
    $lines = [];
    $length = strlen($css);
    $position = 0;

    while ($position < $length) {
        $open = strpos($css, '{', $position);

        if ($open === false) {
            break;
        }

        $prelude = trim(substr($css, $position, $open - $position));

        // Find the matching close brace, counting nested blocks on the way.
        $depth = 1;
        $cursor = $open + 1;

        while ($cursor < $length && $depth > 0) {
            if ($css[$cursor] === '{') {
                $depth++;
            } elseif ($css[$cursor] === '}') {
                $depth--;
            }

            $cursor++;
        }

        $body = substr($css, $open + 1, $cursor - $open - 2);
        $position = $cursor;

        if ($prelude === '') {
            continue;
        }

        // At-rules that hold rules inside them (@media, @supports) are mirrored
        // by mirroring what is inside and keeping the condition.
        if ($prelude[0] === '@') {
            if (strpos($prelude, '@font-face') === 0 || strpos($prelude, '@keyframes') !== false) {
                continue;
            }

            $inner = mirrorRules($body, $swapProperties, $swapShorthands, $keywordSwap, $indent.'  ');

            if ($inner !== []) {
                $lines[] = $indent.$prelude.' {';
                foreach ($inner as $line) {
                    $lines[] = $line;
                }
                $lines[] = $indent.'}';
                $lines[] = '';
            }

            continue;
        }

        $mirrored = [];

        foreach (array_filter(array_map('trim', explode(';', $body))) as $declaration) {
            if (strpos($declaration, ':') === false) {
                continue;
            }

            [$property, $value] = array_map('trim', explode(':', $declaration, 2));
            $property = strtolower($property);

            if (isset($swapProperties[$property])) {
                $result = mirrorDeclaration($property, $value, $swapProperties, $keywordSwap);

                if ($result !== null) {
                    $mirrored[] = $result;
                }

                continue;
            }

            if (in_array($property, $swapShorthands, true)) {
                $parts = preg_split('/\s+/', $value);

                if (count($parts) === 4) {
                    $mirrored[] = $property.': '.$parts[0].' '.$parts[3].' '.$parts[2].' '.$parts[1];
                }

                continue;
            }

            // A nudge in one direction (a hover arrow, a caret) points the
            // other way on a mirrored page.
            if ($property === 'transform'
                && preg_match('/translateX\((-?[0-9.]+)(px|rem|em|%)\)/', $value, $match)) {
                $flipped = (string) (0 - (float) $match[1]);
                $mirrored[] = 'transform: '.str_replace($match[0], 'translateX('.$flipped.$match[2].')', $value);
            }
        }

        if ($mirrored === []) {
            continue;
        }

        $lines[] = $indent.$prelude.' {';
        foreach ($mirrored as $declaration) {
            $lines[] = $indent.'  '.$declaration.';';
        }
        $lines[] = $indent.'}';
        $lines[] = '';
    }

    return $lines;
}

foreach ($sources as $source => $target) {
    $css = file_get_contents(__DIR__.'/../'.$source);

    if ($css === false) {
        fwrite(STDERR, "Cannot read {$source}\n");
        exit(1);
    }

    // Comments carry explanation and no layout.
    $css = preg_replace('!/\*.*?\*/!s', '', $css);

    $lines = mirrorRules($css, $swapProperties, $swapShorthands, $keywordSwap);

    $header = [
        '/*',
        ' * Right-to-left rules, generated from '.$source,
        ' * by tools/build-rtl-css.php. Do not edit this file: change the',
        ' * original and run the script again. Hand-written fixes the mirror',
        ' * cannot decide (a background position, a carousel that keeps its',
        ' * own direction) belong in rtl-overrides.css, which loads after this',
        ' * file.',
        ' */',
        '',
    ];

    file_put_contents(__DIR__.'/../'.$target, implode("\n", array_merge($header, $lines))."\n");

    echo $target.': '.count($lines)." mirrored lines written\n";
}
