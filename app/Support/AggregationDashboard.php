<?php

namespace App\Support;

use App\Models\Submission;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Throwable;

/**
 * The figures of an aggregation overview page (corporate, directorate or business unit / cost unit):
 * what has been planned for one plan (or for all plans), split by source, directorate, business
 * unit and group.
 *
 * Everything comes from the submissions table (the same rows the aggregation views are made of),
 * grouped in SQL; the long tails are folded into "Other" in PHP. Every figure fails soft, so a slow
 * or unavailable database can never break the page.
 */
class AggregationDashboard
{
    /** @param string $plan "year|version"; empty for all plans. @param string $directorate empty for all directorates */
    public function __construct(private readonly string $plan = '', private readonly string $directorate = '')
    {
    }

    /** @return array{items: int, budget: float, units: int, costUnits: int, directorates: int, groups: int, articles: int, accounts: int, projects: int, noDirectorate: int, last: ?Carbon, kinds: array<string, array{items: int, budget: float}>} */
    public function summary(): array
    {
        $kinds = SubmissionActivity::kinds();
        $projects = in_array('project', $kinds, true);

        $kindColumns = '';
        foreach ($kinds as $kind) {
            $column = $kind . '_code';
            $kindColumns .= ", SUM(CASE WHEN {$column} IS NOT NULL THEN 1 ELSE 0 END) AS {$kind}_count"
                . ", SUM(CASE WHEN {$column} IS NOT NULL THEN budget_amount ELSE 0 END) AS {$kind}_budget";
        }

        $summary = [
            'items' => 0, 'budget' => 0.0, 'units' => 0, 'costUnits' => 0, 'directorates' => 0, 'groups' => 0,
            'articles' => 0, 'accounts' => 0, 'projects' => 0, 'noDirectorate' => 0, 'last' => null, 'kinds' => [],
        ];

        foreach ($kinds as $kind) {
            $summary['kinds'][$kind] = ['items' => 0, 'budget' => 0.0];
        }

        try {
            $row = $this->base()
                ->selectRaw(
                    'COUNT(*) AS item_count, SUM(budget_amount) AS budget_sum, MAX(created_at) AS last_submitted, '
                    . 'COUNT(DISTINCT bu_code) AS unit_count, COUNT(DISTINCT cc_code) AS cost_count, '
                    . 'COUNT(DISTINCT directorate) AS directorate_count, COUNT(DISTINCT code_group) AS group_count, '
                    . 'COUNT(DISTINCT article_code) AS distinct_articles, COUNT(DISTINCT account_code) AS distinct_accounts, '
                    . ($projects ? 'COUNT(DISTINCT project_code)' : '0') . ' AS distinct_projects, '
                    . 'SUM(CASE WHEN directorate IS NULL THEN 1 ELSE 0 END) AS no_directorate'
                    . $kindColumns
                )
                ->first();
        } catch (Throwable) {
            return $summary;
        }

        $summary['items'] = (int)($row->item_count ?? 0);
        $summary['budget'] = (float)($row->budget_sum ?? 0);
        $summary['units'] = (int)($row->unit_count ?? 0);
        $summary['costUnits'] = (int)($row->cost_count ?? 0);
        $summary['directorates'] = (int)($row->directorate_count ?? 0);
        $summary['groups'] = (int)($row->group_count ?? 0);
        $summary['articles'] = (int)($row->distinct_articles ?? 0);
        $summary['accounts'] = (int)($row->distinct_accounts ?? 0);
        $summary['projects'] = (int)($row->distinct_projects ?? 0);
        $summary['noDirectorate'] = (int)($row->no_directorate ?? 0);
        $summary['last'] = $this->date($row->last_submitted ?? null);

        foreach ($kinds as $kind) {
            $summary['kinds'][$kind] = [
                'items' => (int)($row->{$kind . '_count'} ?? 0),
                'budget' => (float)($row->{$kind . '_budget'} ?? 0),
            ];
        }

        return $summary;
    }

    /**
     * Budget and item count per directorate, business unit or group, biggest budget first, with the
     * tail folded into "Other" so the list stays short.
     *
     * @param 'directorate'|'unit'|'group' $by
     * @return array{rows: array<int, array{key: string, label: string, items: int, budget: float, share: float, units: int}>, other: ?array{count: int, items: int, budget: float, share: float}, total: float}
     */
    public function breakdown(string $by, int $limit = 10): array
    {
        $empty = ['rows' => [], 'other' => null, 'total' => 0.0];

        [$key, $label, $where] = match ($by) {
            'directorate' => ['directorate', 'MAX(directorate)', null],
            'unit' => ['bu_code', 'MAX(bu_name)', null],
            'group' => ['code_group', 'MAX(code_group_description)', 'code_group'],
            default => [null, null, null],
        };

        if ($key === null) {
            return $empty;
        }

        try {
            $query = $this->base()
                ->selectRaw("{$key} AS group_key, {$label} AS group_label, COUNT(*) AS item_count, SUM(budget_amount) AS budget_sum, COUNT(DISTINCT bu_code) AS unit_count")
                ->groupBy($key);

            if ($where !== null) {
                $query->whereNotNull($where);
            }

            $rows = $query->get();
        } catch (Throwable) {
            return $empty;
        }

        $list = [];

        foreach ($rows as $row) {
            $code = trim((string)$row->group_key);

            $list[] = [
                'key' => $code,
                'label' => trim((string)$row->group_label) !== '' ? trim((string)$row->group_label) : ($code !== '' ? $code : 'Not specified'),
                'items' => (int)$row->item_count,
                'budget' => (float)$row->budget_sum,
                'units' => (int)$row->unit_count,
            ];
        }

        usort($list, fn (array $a, array $b) => $b['budget'] <=> $a['budget'] ?: $b['items'] <=> $a['items']);

        $total = (float)array_sum(array_column($list, 'budget'));
        $share = fn (float $budget) => $total > 0 ? round($budget / $total * 100, 1) : 0.0;

        $top = array_map(fn (array $row) => $row + ['share' => $share($row['budget'])], array_slice($list, 0, $limit));
        $rest = array_slice($list, $limit);

        return [
            'rows' => $top,
            'other' => $rest === [] ? null : [
                'count' => count($rest),
                'items' => (int)array_sum(array_column($rest, 'items')),
                'budget' => (float)array_sum(array_column($rest, 'budget')),
                'share' => $share((float)array_sum(array_column($rest, 'budget'))),
            ],
            'total' => $total,
        ];
    }

    /** Submissions of the plan (all plans when empty), deleted ones left out. */
    private function base(): Builder
    {
        $query = Submission::query();

        [$year, $version] = array_pad(explode('|', trim($this->plan), 2), 2, '');
        $year = trim($year);
        $version = trim($version);

        if ($year !== '') {
            $query->whereRaw(BudgetStamp::yearExpression() . ' = ?', [$year]);
        }

        if ($version !== '') {
            $query->whereRaw(BudgetStamp::versionExpression() . ' = ?', [$version]);
        }

        if (trim($this->directorate) !== '') {
            $query->where('directorate', trim($this->directorate));
        }

        return $query;
    }

    private function date(mixed $value): ?Carbon
    {
        if (blank($value)) {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (Throwable) {
            return null;
        }
    }
}
