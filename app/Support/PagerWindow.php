<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * The page numbers a pager shows.
 *
 * A list can run to hundreds of pages, so the bar cannot print every number.
 * It always offers the first and the last page, the pages just around the one
 * you are on, and a gap where the rest are skipped. A gap of a single page is
 * filled in rather than replaced by an ellipsis, because a number costs no more
 * room than the ellipsis and one click fewer.
 */
class PagerWindow
{
    /**
     * Stands for the pages a pager leaves out.
     */
    public const GAP = 'gap';

    /**
     * The numbers to show, in order, with GAP where pages are skipped.
     *
     * @return array<int, int|string>
     */
    public static function pages(LengthAwarePaginator $paginator, int $around = 2): array
    {
        $last = max(1, $paginator->lastPage());
        $current = min(max(1, $paginator->currentPage()), $last);

        $numbers = [1 => true, $last => true];
        for ($page = max(2, $current - $around); $page <= min($last - 1, $current + $around); $page++) {
            $numbers[$page] = true;
        }

        ksort($numbers);

        $items = [];
        $previous = null;
        foreach (array_keys($numbers) as $page) {
            if ($previous !== null) {
                $skipped = $page - $previous;
                if ($skipped === 2) {
                    // One page fits between the two; show it instead of a gap.
                    $items[] = $previous + 1;
                } elseif ($skipped > 2) {
                    $items[] = self::GAP;
                }
            }

            $items[] = $page;
            $previous = $page;
        }

        return $items;
    }
}
