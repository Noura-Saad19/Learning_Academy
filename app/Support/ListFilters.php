<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * The column filters on the list screens.
 *
 * Each filter is a select with a fixed set of answers the page itself offers,
 * so only those answers are accepted: a value typed into the address bar that
 * the page does not offer is ignored instead of reaching the query.
 *
 * A filter reads as a plain pair of pieces: the value the request asked for,
 * and the rows that value keeps. The controller works out the first with
 * value() and the second with equals(), archived() or a callback, and hands
 * the same value to the view so the select shows what is being applied.
 */
class ListFilters
{
    /**
     * The chosen value for one filter, or '' when nothing usable was chosen.
     */
    public static function value(Request $request, string $key, array $allowed): string
    {
        $value = $request->query($key, '');

        if (! is_string($value)) {
            return '';
        }

        return self::from($value, $allowed);
    }

    /**
     * The same check for a value that did not arrive in the query string, such
     * as the filter a bulk action posts back with the rows it acts on.
     *
     * @param  mixed  $value
     */
    public static function from($value, array $allowed): string
    {
        if (! is_string($value)) {
            return '';
        }

        $value = trim($value);

        foreach ($allowed as $option) {
            if ((string) $option === $value) {
                return $value;
            }
        }

        return '';
    }

    /**
     * Keep the rows whose column holds this value.
     *
     * @param  \Illuminate\Database\Eloquent\Builder|\Illuminate\Database\Query\Builder  $query
     */
    public static function equals($query, string $column, string $value)
    {
        return $value === '' ? $query : $query->where($column, $value);
    }

    /**
     * active / archived for the tables that carry an archived_at column.
     *
     * @param  \Illuminate\Database\Eloquent\Builder|\Illuminate\Database\Query\Builder  $query
     */
    public static function archived($query, string $column, string $value)
    {
        if ($value === 'active') {
            return $query->whereNull($column);
        }

        if ($value === 'archived') {
            return $query->whereNotNull($column);
        }

        return $query;
    }

    /**
     * The distinct values a column holds, as value => label, for a select that
     * offers the values that are really in the table rather than a guess.
     */
    public static function distinct(string $table, string $column, int $limit = 200): array
    {
        return DB::table($table)
            ->whereNotNull($column)
            ->where($column, '!=', '')
            ->distinct()
            ->orderBy($column)
            ->limit($limit)
            ->pluck($column, $column)
            ->all();
    }

    /**
     * True when at least one filter in the bar carries a value, which is what
     * the Clear button and the "nothing matches" sentence are shown from.
     */
    public static function any(array $filters): bool
    {
        foreach ($filters as $filter) {
            if (($filter['value'] ?? '') !== '') {
                return true;
            }
        }

        return false;
    }
}
