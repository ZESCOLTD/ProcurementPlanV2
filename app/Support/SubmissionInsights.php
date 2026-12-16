<?php

namespace App\Support;

use App\Models\Submission;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Extra dashboard figures that go beyond "who submitted what": the recent pace of submissions,
 * where the money sits (directorates, funding sources), when tenders are planned and how complete
 * the data is. All of it comes from the submissions table.
 *
 * Every figure is read-only and every part fails soft (an empty result), so a slow or unavailable
 * database can never break the dashboard. Grouping that depends on date functions is done in PHP so
 * the same code runs on Oracle and on the test database. The whole set is cached briefly because the
 * dashboard re-renders on every click and every keystroke in its search box.
 */
class SubmissionInsights
{
    public const TREND_DAYS = 14;
    public const CACHE_SECONDS = 120;

    /** Columns that may be grouped on. The name goes into SQL, so it is never taken from outside. */
    private const GROUPS = ['directorate', 'funding_source'];

    public function __construct(private readonly ?string $plan = null, private readonly ?string $directorate = null)
    {
    }

    /** The whole set, cached for a couple of minutes per plan and directorate. */
    public static function cached(?string $plan, ?string $directorate = null): array
    {
        return Cache::remember(self::cacheKey($plan, $directorate), self::CACHE_SECONDS, fn() => (new self($plan, $directorate))->all());
    }

    public static function forget(?string $plan, ?string $directorate = null): void
    {
        Cache::forget(self::cacheKey($plan, $directorate));
    }

    public static function cacheKey(?string $plan, ?string $directorate = null): string
    {
        return 'dashboard.insights.' . (filled($plan) ? preg_replace('/[^A-Za-z0-9_-]/', '_', $plan) : 'all')
            . '.' . (filled($directorate) ? md5($directorate) : 'all');
    }

    public function all(): array
    {
        return [
            'built_at' => now(),
            'trend' => $this->trend(),
            'directorates' => $this->breakdown('directorate', 'Not specified'),
            'funding' => $this->breakdown('funding_source', 'Not specified', 6),
            'tenders' => $this->tenders(),
            'health' => $this->health(),
            'largest' => $this->largest(),
        ];
    }

    /**
     * Items saved per day over the last TREND_DAYS days (today included), oldest first.
     *
     * @return array{days: array<int, array{date: Carbon, items: int, budget: float}>, items: int, max: int}
     */
    public function trend(int $days = self::TREND_DAYS): array
    {
        $from = now()->subDays($days - 1)->startOfDay();

        $buckets = [];
        for ($i = 0; $i < $days; $i++) {
            $day = $from->copy()->addDays($i);
            $buckets[$day->format('Y-m-d')] = ['date' => $day, 'items' => 0, 'budget' => 0.0];
        }

        try {
            $rows = $this->base()
                ->where('created_at', '>=', $from)
                ->toBase()
                ->get(['created_at', 'budget_amount']);
        } catch (Throwable) {
            $rows = collect();
        }

        foreach ($rows as $row) {
            $at = $this->date($row->created_at);
            $key = $at?->format('Y-m-d');

            if ($key !== null && isset($buckets[$key])) {
                $buckets[$key]['items']++;
                $buckets[$key]['budget'] += (float)$row->budget_amount;
            }
        }

        $buckets = array_values($buckets);

        return [
            'days' => $buckets,
            'items' => array_sum(array_column($buckets, 'items')),
            'max' => max(1, ...array_column($buckets, 'items')),
        ];
    }

    /**
     * Budget and item count per value of a column, biggest budget first, with the tail folded into
     * "Other" so the list stays short.
     *
     * @return array{rows: array<int, array{label: string, items: int, budget: float}>, other: ?array{count: int, items: int, budget: float}, total: float}
     */
    public function breakdown(string $column, string $blankLabel, int $limit = 8): array
    {
        if (!in_array($column, self::GROUPS, true)) {
            return ['rows' => [], 'other' => null, 'total' => 0.0];
        }

        try {
            $rows = $this->base()
                ->selectRaw("{$column} AS group_label, COUNT(*) AS item_count, SUM(budget_amount) AS budget_sum")
                ->groupBy($column)
                ->get();
        } catch (Throwable) {
            return ['rows' => [], 'other' => null, 'total' => 0.0];
        }

        $merged = [];
        foreach ($rows as $row) {
            $label = trim((string)$row->group_label);
            $label = $label === '' ? $blankLabel : $label;

            $merged[$label]['items'] = ($merged[$label]['items'] ?? 0) + (int)$row->item_count;
            $merged[$label]['budget'] = ($merged[$label]['budget'] ?? 0.0) + (float)$row->budget_sum;
        }

        $list = [];
        foreach ($merged as $label => $figures) {
            $list[] = ['label' => (string)$label] + $figures;
        }

        usort($list, fn($a, $b) => $b['budget'] <=> $a['budget'] ?: $b['items'] <=> $a['items']);

        $total = array_sum(array_column($list, 'budget'));
        $top = array_slice($list, 0, $limit);
        $rest = array_slice($list, $limit);

        return [
            'rows' => $top,
            'other' => $rest === [] ? null : [
                'count' => count($rest),
                'items' => array_sum(array_column($rest, 'items')),
                'budget' => array_sum(array_column($rest, 'budget')),
            ],
            'total' => (float)$total,
        ];
    }

    /**
     * Planned tender advertising by month, oldest first.
     *
     * @return array{months: array<int, array{key: string, label: string, items: int, budget: float}>, dated: int, max: int}
     */
    public function tenders(int $maxMonths = 18): array
    {
        try {
            $rows = $this->base()
                ->whereNotNull('tender_advertised_at')
                ->toBase()
                ->get(['tender_advertised_at', 'budget_amount']);
        } catch (Throwable) {
            return ['months' => [], 'dated' => 0, 'max' => 1];
        }

        $months = [];
        $dated = 0;

        foreach ($rows as $row) {
            $at = $this->date($row->tender_advertised_at);

            if (!$at || $at->year < 1990 || $at->year > 2100) {
                continue;
            }

            $key = $at->format('Y-m');
            $months[$key] ??= ['key' => $key, 'label' => $at->format('M Y'), 'items' => 0, 'budget' => 0.0];
            $months[$key]['items']++;
            $months[$key]['budget'] += (float)$row->budget_amount;
            $dated++;
        }

        ksort($months);
        $months = array_slice(array_values($months), 0, $maxMonths);

        return [
            'months' => $months,
            'dated' => $dated,
            'max' => max(1, ...array_merge([1], array_column($months, 'items'))),
        ];
    }

    /**
     * How many items are missing something that planning needs.
     *
     * @return array{total: int, checks: array<int, array{label: string, count: int, percent: int}>}
     */
    public function health(): array
    {
        try {
            $row = $this->base()
                ->selectRaw(
                    'COUNT(*) AS item_count, '
                    . 'SUM(CASE WHEN tender_advertised_at IS NULL THEN 1 ELSE 0 END) AS no_tender, '
                    . 'SUM(CASE WHEN contract_execution_at IS NULL THEN 1 ELSE 0 END) AS no_contract, '
                    . 'SUM(CASE WHEN funding_source IS NULL THEN 1 ELSE 0 END) AS no_funding, '
                    . 'SUM(CASE WHEN budget_amount IS NULL OR budget_amount <= 0 THEN 1 ELSE 0 END) AS no_budget, '
                    . 'SUM(CASE WHEN created_by_man_no IS NULL THEN 1 ELSE 0 END) AS no_person'
                )
                ->first();
        } catch (Throwable) {
            return ['total' => 0, 'checks' => []];
        }

        $total = (int)($row->item_count ?? 0);

        $checks = [];
        foreach ([
            'no_tender' => 'No tender advertising date',
            'no_contract' => 'No contract execution date',
            'no_funding' => 'No funding source',
            'no_budget' => 'No budget amount',
            'no_person' => 'Loaded by the system (no person recorded)',
        ] as $field => $label) {
            $count = (int)($row->{$field} ?? 0);
            $checks[] = [
                'label' => $label,
                'count' => $count,
                'percent' => $total > 0 ? (int)round($count / $total * 100) : 0,
            ];
        }

        return ['total' => $total, 'checks' => $checks];
    }

    /**
     * The biggest items by budget, to show where the money is concentrated.
     *
     * @return array<int, array{id: mixed, kind: string, code: ?string, description: ?string, unit: ?string, budget: float}>
     */
    public function largest(int $limit = 5): array
    {
        try {
            $rows = $this->base()
                ->orderBy('budget_amount', 'desc')
                ->orderBy('id', 'desc')
                ->take($limit)
                ->get();
        } catch (Throwable) {
            return [];
        }

        return $rows->map(function (Submission $row) {
            $kind = match (true) {
                filled($row->article_code) => 'article',
                filled($row->account_code) => 'account',
                filled($row->project_code) => 'project',
                default => 'other',
            };

            $description = $kind === 'article'
                ? ($row->article_description ?: $row->procurement_description)
                : $row->procurement_description;

            return [
                'id' => $row->getKey(),
                'kind' => $kind,
                'code' => $this->text($row->{$kind . '_code'} ?? null),
                'description' => $this->text($description),
                'unit' => $this->text($row->bu_name),
                'budget' => (float)$row->budget_amount,
            ];
        })->values()->all();
    }

    // ------------------------------------------------------------------ internals

    private function base(): Builder
    {
        return Submission::query()
            ->when(filled($this->plan), fn(Builder $query) => BudgetStamp::wherePlan($query, $this->plan))
            ->when(filled($this->directorate), fn(Builder $query) => $query->where('directorate', $this->directorate));
    }

    private function text($value): ?string
    {
        $value = trim((string)$value);

        return $value === '' ? null : $value;
    }

    private function date($value): ?Carbon
    {
        if (blank($value)) {
            return null;
        }

        if ($value instanceof Carbon) {
            return $value;
        }

        try {
            return Carbon::parse($value);
        } catch (Throwable) {
            return null;
        }
    }
}
