<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * "Sort by" for the list pages and their Excel downloads.
 *
 * A sort is written "column:direction", for example budget_amount:desc. Each page lists the sorts
 * it offers (value => label). Anything that is not on that list is ignored, so an edited address
 * can neither sort by another column nor put text into the query.
 */
class ListSort
{
    /**
     * @param array<string, string> $options the sorts a page offers
     * @return array{0: string, 1: string}|null column and direction, or null for the page's own order
     */
    public static function resolve(?string $sort, array $options): ?array
    {
        $sort = (string)$sort;

        if ($sort === '' || !array_key_exists($sort, $options)) {
            return null;
        }

        [$column, $direction] = array_pad(explode(':', $sort, 2), 2, 'asc');

        return [$column, strtolower($direction) === 'desc' ? 'desc' : 'asc'];
    }

    /**
     * Add the chosen sort to the query. Call it before the page's own order so that rows with an
     * equal value still come out in a steady order (and pages do not repeat or skip rows).
     *
     * @param array<string, string> $options
     */
    public static function apply(EloquentBuilder|QueryBuilder $query, ?string $sort, array $options): bool
    {
        $resolved = self::resolve($sort, $options);

        if ($resolved === null) {
            return false;
        }

        [$column, $direction] = $resolved;

        $base = $query instanceof EloquentBuilder ? $query->getQuery() : $query;

        // Rows with no value go last whichever way the column is sorted. Oracle puts them first
        // when sorting high to low, which would bury the biggest amounts under empty ones.
        if (in_array($base->getConnection()->getDriverName(), ['oracle', 'oci8', 'pgsql', 'sqlite'], true)) {
            $base->orderByRaw($base->getGrammar()->wrap($column) . ' ' . $direction . ' NULLS LAST');
        } else {
            $base->orderBy($column, $direction);
        }

        return true;
    }
}
