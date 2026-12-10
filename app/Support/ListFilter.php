<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Filters for the submission lists. A box takes one value or several:
 *
 *   1409100                       one value        -> contains (as before: "14091" finds 1409100)
 *   1409100, 1501400 1501401      several values   -> each one matches exactly
 *   1409*, 1501400                trailing *       -> starts with
 *
 * Commas, semicolons, spaces and new lines all separate values, so a column pasted from Excel
 * works. Matching ignores upper/lower case. Lists are cut at LIMIT values and chunked below
 * Oracle's 1000-item IN limit.
 */
class ListFilter
{
    public const LIMIT = 1000;

    private const CHUNK = 500;

    /** @return string[] the distinct values typed, in order */
    public static function tokens(?string $input): array
    {
        $parts = preg_split('/[\s,;]+/u', (string)$input, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $unique = [];

        foreach ($parts as $part) {
            $unique[mb_strtolower($part)] ??= $part;
        }

        return array_values($unique);
    }

    public static function count(?string $input): int
    {
        return count(self::tokens($input));
    }

    public static function exceedsLimit(?string $input): bool
    {
        return self::count($input) > self::LIMIT;
    }

    /**
     * @param string   $column       a column name from our own code (never user input)
     * @param string[] $alsoContains more columns searched when a single plain value is typed
     */
    public static function apply(Builder $query, string $column, ?string $input, array $alsoContains = []): Builder
    {
        $tokens = array_slice(self::tokens($input), 0, self::LIMIT);

        if ($tokens === []) {
            return $query;
        }

        $exact = [];
        $prefix = [];

        foreach ($tokens as $token) {
            if (str_ends_with($token, '*')) {
                $stem = rtrim($token, '*');

                if ($stem !== '') {
                    $prefix[] = mb_strtolower($stem);
                }

                continue;
            }

            $exact[] = mb_strtolower($token);
        }

        if ($exact === [] && $prefix === []) {
            return $query; // only "*" was typed
        }

        // One plain value behaves as it always did: contains.
        if (count($exact) === 1 && $prefix === []) {
            $like = '%' . self::escapeLike($exact[0]) . '%';

            return $query->where(function (Builder $inner) use ($column, $alsoContains, $like) {
                $inner->whereRaw("LOWER({$column}) LIKE ? ESCAPE '\\'", [$like]);

                foreach ($alsoContains as $other) {
                    $inner->orWhereRaw("LOWER({$other}) LIKE ? ESCAPE '\\'", [$like]);
                }
            });
        }

        return $query->where(function (Builder $inner) use ($column, $exact, $prefix) {
            foreach (array_chunk($exact, self::CHUNK) as $chunk) {
                $inner->orWhereIn(DB::raw("LOWER({$column})"), $chunk);
            }

            foreach ($prefix as $stem) {
                $inner->orWhereRaw("LOWER({$column}) LIKE ? ESCAPE '\\'", [self::escapeLike($stem) . '%']);
            }
        });
    }

    private static function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
