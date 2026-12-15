<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * The order an admin list is read in.
 *
 * Every table has an order it keeps on its own: the requests queue is worked
 * from the request that has waited longest, the coupon list from the newest
 * code. Sorting is something the admin asks for, so it is only applied when
 * the address names a column the page offers; with no column in the address
 * the table keeps exactly the order it always had.
 *
 * The column travels as ?sort=<key>&dir=asc|desc beside the search and the
 * filters, so a filtered and sorted list is a link someone can send, and a
 * reload shows the same rows in the same order.
 */
class ListSort
{
    public const ASC = 'asc';

    public const DESC = 'desc';

    /**
     * The column the address asked for, or '' when it asked for none or for
     * one this page does not offer.
     *
     * @param  array<string, mixed>  $columns  key => the SQL column it reads
     */
    public static function key(Request $request, array $columns): string
    {
        $key = $request->query('sort', '');

        return is_string($key) && array_key_exists($key, $columns) ? $key : '';
    }

    /**
     * Which way round. A column that is named with no direction, or with a
     * direction that means nothing, is read the way a first click reads it.
     */
    public static function direction(Request $request, string $key): string
    {
        if ($key === '') {
            return '';
        }

        return $request->query('dir') === self::DESC ? self::DESC : self::ASC;
    }

    /**
     * Put the asked-for order on the query. The column may be one name, a list
     * of names, or a subquery - the course name of a coupon is read through one
     * so the coupon list needs no join.
     *
     * @param  \Illuminate\Database\Eloquent\Builder|\Illuminate\Database\Query\Builder  $query
     * @param  array<string, mixed>  $columns
     * @return \Illuminate\Database\Eloquent\Builder|\Illuminate\Database\Query\Builder
     */
    public static function apply($query, array $columns, string $key, string $direction)
    {
        if ($key === '') {
            return $query;
        }

        $column = $columns[$key];

        foreach (is_array($column) ? $column : [$column] as $one) {
            $query->orderBy($one, $direction);
        }

        return $query;
    }

    /**
     * The link that sorts by one column, carrying the search, the filters and
     * the tab it was clicked on. Clicking the column that is already sorted
     * turns the order round; any other column starts ascending.
     */
    public static function link(string $key, string $sort, string $direction): string
    {
        $next = $sort === $key && $direction === self::ASC ? self::DESC : self::ASC;

        return request()->fullUrlWithQuery([
            'sort' => $key,
            'dir' => $next,
            'page' => null,
        ]);
    }
}
