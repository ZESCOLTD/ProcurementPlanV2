<?php

namespace App\Support;

use App\Models\Budget;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * The budget year and plan version that was selected (Budget year page) when something was submitted.
 *
 * They are stored in `submissions.budget_year` and `submissions.budget_version`, next to
 * `annual_tag` (the calendar year the row was saved in). Everything here keeps working before the
 * migration has run: nothing is stamped and readers use `annual_tag`.
 */
class BudgetStamp
{
    private const CACHE_KEY = 'submissions_has_budget_year';

    private static ?bool $ready = null;

    /** True once both columns exist. Only a positive answer is cached across requests. */
    public static function ready(): bool
    {
        if (self::$ready === true || Cache::get(self::CACHE_KEY) === true) {
            return self::$ready = true;
        }

        if (self::$ready !== null) {
            return self::$ready;
        }

        try {
            self::$ready = Schema::hasColumn('submissions', 'budget_year')
                && Schema::hasColumn('submissions', 'budget_version');
        } catch (Throwable) {
            return false;
        }

        if (self::$ready) {
            Cache::put(self::CACHE_KEY, true, now()->addHours(12));
        }

        return self::$ready;
    }

    public static function forget(): void
    {
        self::$ready = null;
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Columns to write on a newly submitted row: the plan selected right now.
     * Empty when nothing is selected or the columns do not exist yet.
     *
     * @return array{budget_year?: string, budget_version?: ?string}
     */
    public static function current(): array
    {
        $year = trim((string)session('current_budget'));

        if ($year === '' || !self::ready()) {
            return [];
        }

        $version = trim((string)session('version'));

        return ['budget_year' => $year, 'budget_version' => $version !== '' ? $version : null];
    }

    /** SQL for "the budget year of a row": the stamped one, else the calendar year it was saved in. */
    public static function yearExpression(): string
    {
        return self::ready() ? 'COALESCE(budget_year, annual_tag)' : 'annual_tag';
    }

    /** SQL for "the plan version of a row". */
    public static function versionExpression(): string
    {
        return self::ready() ? 'COALESCE(budget_version, version)' : 'version';
    }

    private const TAG_CACHE_KEY = 'budgets_has_annual_tag';

    private static ?bool $plansTagged = null;

    /** True once the budgets table has its annual_tag column (the plan carries its own tag). */
    public static function plansTagged(): bool
    {
        if (self::$plansTagged === true || Cache::get(self::TAG_CACHE_KEY) === true) {
            return self::$plansTagged = true;
        }

        if (self::$plansTagged !== null) {
            return self::$plansTagged;
        }

        try {
            self::$plansTagged = Schema::hasColumn('budgets', 'annual_tag');
        } catch (Throwable) {
            return false;
        }

        if (self::$plansTagged) {
            Cache::put(self::TAG_CACHE_KEY, true, now()->addHours(12));
        }

        return self::$plansTagged;
    }

    /**
     * The annual tag to save on a newly submitted row: the one set on the selected plan (Budget year
     * page). A plan without a tag uses its year; with no plan selected the calendar year is used.
     */
    public static function annualTag(): string
    {
        $year = trim((string)session('current_budget'));

        if ($year === '' || !ctype_digit($year)) {
            return now()->format('Y');
        }

        $tag = '';

        if (self::plansTagged()) {
            try {
                $version = trim((string)session('version'));

                $tag = trim((string)Budget::query()
                    ->where('year', (int)$year)
                    ->when($version !== '' && ctype_digit($version), fn ($query) => $query->where('version', (int)$version))
                    ->orderBy('id', 'desc')
                    ->value('annual_tag'));
            } catch (Throwable) {
                $tag = '';
            }
        }

        return $tag !== '' ? $tag : $year;
    }

    /**
     * The tag of every plan, keyed "year|version", for showing the plan's tag next to rows that were
     * stamped with that plan.
     *
     * @return array<string, string>
     */
    public static function planTags(): array
    {
        if (!self::plansTagged()) {
            return [];
        }

        try {
            $tags = [];

            foreach (Budget::query()->whereNotNull('annual_tag')->get(['year', 'version', 'annual_tag']) as $plan) {
                $tag = trim((string)$plan->annual_tag);

                if ($tag !== '') {
                    $tags[trim((string)$plan->year) . '|' . trim((string)$plan->version)] = $tag;
                }
            }

            return $tags;
        } catch (Throwable) {
            return [];
        }
    }
}
