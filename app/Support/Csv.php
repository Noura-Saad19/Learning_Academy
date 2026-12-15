<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The spreadsheet the admin screens hand out.
 *
 * Every list in the dashboard answers the same way: the rows the screen is
 * showing, with the filters and the search still applied, as one file. Three
 * rules keep those files usable on a machine that has never heard of them:
 *
 * - the bytes start with a byte-order mark, so Excel reads the Arabic as Arabic
 *   instead of as a row of question marks;
 * - the header row is written in the language the admin is reading, because it
 *   is the same page they were just looking at;
 * - money is a plain number, not a formatted string, so a column of it can be
 *   summed without the reader fixing anything first.
 *
 * The rows are streamed rather than collected, so a long list does not have to
 * fit in memory. A cap keeps one careless press from building a file the
 * browser cannot finish: when the cap is reached the file ends with a line that
 * says so, in the admin's language, instead of stopping silently.
 */
class Csv
{
    /** The most rows one export will write. */
    public const MAX_ROWS = 20000;

    /**
     * Build the download.
     *
     * @param  string  $name  the file name without its extension; a date is added
     * @param  array<int, string>  $headers  the header row, already translated
     * @param  iterable<int, array<int, mixed>>  $rows  one array per row, in header order
     */
    public static function download(string $name, array $headers, iterable $rows): StreamedResponse
    {
        $filename = $name.'-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');

            // The mark Excel looks for before it will believe the file is UTF-8.
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);

            $written = 0;
            $capped = false;

            foreach ($rows as $row) {
                if ($written >= self::MAX_ROWS) {
                    $capped = true;

                    break;
                }

                fputcsv($out, $row);
                $written++;
            }

            if ($capped) {
                fputcsv($out, [__('admin.exports.capped', ['rows' => number_format(self::MAX_ROWS)])]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * A money column. Two decimals, no thousands separator, no currency sign:
     * the sheet says what the column is in its header.
     */
    public static function money($amount): string
    {
        return number_format((float) $amount, 2, '.', '');
    }

    /**
     * A date as the academy writes dates, or an empty cell when there is none.
     */
    public static function date($value): string
    {
        return $value === null ? '' : \Illuminate\Support\Carbon::parse($value)->format('Y-m-d');
    }
}
