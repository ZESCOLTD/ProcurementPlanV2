<?php

namespace App\Support;

use App\Models\Budget;
use App\Models\Submission;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * What the signed-in user is looking at, chosen once in the top bar and used by every page:
 *
 *  - the plan (budget year and version), kept in the session as `current_budget` and `version`
 *    (the same values the Budget year page sets), and
 *  - the directorate, kept in the session as `scope_directorate`. Empty means every directorate.
 *
 * Lists, dashboards, aggregations, schedules and downloads read these through the helpers below, so
 * a page and its Excel file always narrow the same way.
 */
class ActiveScope
{
    public const DIRECTORATE_KEY = 'scope_directorate';

    private const DIRECTORATES_CACHE = 'active_scope.directorates';

    /** The selected plan as "year|version"; empty when none has been picked. */
    public static function plan(): string
    {
        return Aggregation::currentPlan();
    }

    /** @return array{0: string, 1: string} year and version of the selected plan */
    public static function planParts(): array
    {
        $year = trim((string)session('current_budget'));

        return [$year, $year === '' ? '' : trim((string)session('version'))];
    }

    /** The selected directorate; empty means every directorate. */
    public static function directorate(): string
    {
        return trim((string)session(self::DIRECTORATE_KEY));
    }

    public static function setDirectorate(?string $directorate): void
    {
        $directorate = trim((string)$directorate);

        if ($directorate === '') {
            session()->forget(self::DIRECTORATE_KEY);
        } else {
            session()->put(self::DIRECTORATE_KEY, $directorate);
        }
    }

    /**
     * Plans to choose from in the top bar, newest first: those set up on the Budget year page, and
     * the one in use even if it is no longer listed.
     *
     * @return array<int, array{value: string, label: string}>
     */
    public static function plans(): array
    {
        $plans = [];

        try {
            foreach (Budget::query()->get(['year', 'version']) as $budget) {
                $year = trim((string)$budget->year);

                if ($year !== '') {
                    $plans[$year . '|' . trim((string)$budget->version)] = [$year, trim((string)$budget->version)];
                }
            }
        } catch (Throwable) {
            // the list is a convenience: fall back to the plan in use
        }

        $current = self::plan();

        if ($current !== '' && !isset($plans[$current])) {
            [$year, $version] = self::planParts();
            $plans[$current] = [$year, $version];
        }

        uasort($plans, fn (array $a, array $b) => strnatcmp($b[0], $a[0]) ?: strnatcmp($b[1], $a[1]));

        return array_values(array_map(
            fn (string $value) => ['value' => $value, 'label' => Aggregation::planLabel($value)],
            array_keys($plans)
        ));
    }

    /**
     * Directorates to choose from: the ones that have submissions. Kept for a few minutes because
     * every page asks for it.
     *
     * @return string[]
     */
    public static function directorates(): array
    {
        try {
            $list = Cache::remember(self::DIRECTORATES_CACHE, now()->addMinutes(5), fn () => SubmissionList::directorates());
        } catch (Throwable) {
            $list = [];
        }

        $current = self::directorate();

        if ($current !== '' && !in_array($current, $list, true)) {
            $list[] = $current;
            sort($list);
        }

        return $list;
    }

    /** Whether a plan value from the browser is one of the plans on offer. */
    public static function isKnownPlan(string $plan): bool
    {
        return in_array($plan, array_column(self::plans(), 'value'), true);
    }

    /** Whether a directorate value from the browser is one of the directorates on offer. */
    public static function isKnownDirectorate(string $directorate): bool
    {
        return in_array($directorate, self::directorates(), true);
    }

    /**
     * Narrow a query on the submissions table (or on a view with the same plan columns) to the
     * selected plan and directorate. Pass plan and directorate to use other values than the selected ones.
     *
     * @param \Illuminate\Database\Eloquent\Builder|\Illuminate\Database\Query\Builder $query
     */
    public static function apply($query, ?string $plan = null, ?string $directorate = null)
    {
        BudgetStamp::wherePlan($query, $plan ?? self::plan());

        $directorate = trim((string)($directorate ?? self::directorate()));

        if ($directorate !== '') {
            $query->where('directorate', $directorate);
        }

        return $query;
    }

    /** Throw away the remembered directorate list (after an upload changed what exists). */
    public static function forgetDirectorates(): void
    {
        Cache::forget(self::DIRECTORATES_CACHE);
    }
}
