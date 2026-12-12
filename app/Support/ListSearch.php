<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class ListSearch
{
    public static function term(Request $request): string
    {
        $value = $request->query('q', '');

        return is_string($value) ? mb_substr(trim($value), 0, 100) : '';
    }

    public static function apply(Builder $query, string $term, array $columns): Builder
    {
        if ($term === '') {
            return $query;
        }

        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';

        return $query->where(function (Builder $matches) use ($columns, $like) {
            foreach ($columns as $column) {
                // Column names are supplied by the controller, never by the request.
                $matches->orWhereRaw("{$column} like ? escape '!'", [$like]);
            }
        });
    }
}
