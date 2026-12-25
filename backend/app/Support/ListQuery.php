<?php

namespace App\Support;

use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** Query-string list helpers for the admin tables (?q=&sort=-name&page=). */
class ListQuery
{
    /** Search: every word must match one of the columns. */
    public static function search(Builder $query, ?string $q, array $columns): Builder
    {
        foreach (preg_split('/\s+/', trim((string) $q), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $query->where(function (Builder $w) use ($columns, $word) {
                foreach ($columns as $column) {
                    $w->orWhere($column, 'like', '%'.addcslashes($word, '%_\\').'%');
                }
            });
        }

        return $query;
    }

    /** ?sort=name / ?sort=-name, only keys in $allowed (key => column). */
    public static function sort(Builder $query, Request $request, array $allowed, string $default): Builder
    {
        $sort = (string) $request->query('sort', $default);
        $column = $allowed[ltrim($sort, '-')] ?? null;

        if (! $column) {
            $sort = $default;
            $column = $allowed[ltrim($sort, '-')];
        }

        return $query->orderBy($column, str_starts_with($sort, '-') ? 'desc' : 'asc');
    }

    /**
     * 10 rows in list view; 24 cards in grid view — fills 2/3/4 columns evenly.
     * Lists that offer a grid ($gridable) show it by default; ?view=table switches to rows (18h).
     */
    public static function perPage(bool $gridable = false): int
    {
        $view = request()->query('view');

        return ($gridable ? $view !== 'table' : $view === 'grid') ? 24 : 10;
    }
}
