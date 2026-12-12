<?php

namespace App\Support;

use Illuminate\Http\Request;

class ListSearch
{
    public static function term(Request $request, string $key = 'q'): string
    {
        // input(), not query(): a bulk action posts the search it was made under.
        $value = $request->input($key, '');

        return is_string($value) ? mb_substr(trim($value), 0, 100) : '';
    }

    /**
     * The same free-text search works on an Eloquent query and on a plain
     * database query, because the lists are built both ways: the admin tables
     * read models, and the request and review queues join tables directly.
     *
     * @param  \Illuminate\Database\Eloquent\Builder|\Illuminate\Database\Query\Builder  $query
     * @return \Illuminate\Database\Eloquent\Builder|\Illuminate\Database\Query\Builder
     */
    public static function apply($query, string $term, array $columns)
    {
        if ($term === '') {
            return $query;
        }

        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';

        return $query->where(function ($matches) use ($columns, $like) {
            foreach ($columns as $column) {
                // Column names are supplied by the controller, never by the request.
                $matches->orWhereRaw("{$column} like ? escape '!'", [$like]);
            }
        });
    }
}
