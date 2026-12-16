<?php

namespace App\Support;

use App\Http\Middleware\EnsureProjectSubmissionsReady;
use App\Models\Budget;
use App\Models\Submission;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Throwable;

/**
 * Read-only figures behind the dashboard: what has been submitted, by whom and by which
 * business unit. Everything is derived from the submissions table (created_by_* columns are
 * stamped on every save and import), so no extra tracking table is needed.
 *
 * Grouping is done in SQL; paging is left to the caller. Oracle cannot count a grouped query
 * through the framework paginator, and there is only one row per person / business unit.
 */
class SubmissionActivity
{
    /** @param string|null $plan "year|version"; empty for all plans. @param string|null $directorate empty for all directorates */
    public function __construct(private readonly ?string $plan = null, private readonly ?string $directorate = null)
    {
    }

    /** @return string[] kinds that can be counted on this database */
    public static function kinds(): array
    {
        $kinds = ['article', 'account'];

        if (EnsureProjectSubmissionsReady::isReady()) {
            $kinds[] = 'project';
        }

        return $kinds;
    }

    /**
     * The plans (budget year and version) to choose from, newest first: the ones that hold submissions
     * and the ones set up on the Budget year page. A row counts under its stamped plan, else the
     * calendar year it was saved in.
     *
     * @return array<int, array{value: string, label: string}>
     */
    public static function plans(): array
    {
        $plans = [];
        $add = function (mixed $year, mixed $version) use (&$plans) {
            $year = trim((string)$year);
            $version = trim((string)$version);

            if ($year !== '') {
                $plans[$year . '|' . $version] = [$year, $version];
            }
        };

        try {
            $year = BudgetStamp::yearExpression();
            $version = BudgetStamp::versionExpression();

            foreach (Submission::query()->selectRaw("{$year} AS plan_year, {$version} AS plan_version, COUNT(*) AS item_count")->groupByRaw("{$year}, {$version}")->get() as $row) {
                $add($row->plan_year, $row->plan_version);
            }
        } catch (Throwable) {
            // the list is only a convenience: fall through to the plans that are known otherwise
        }

        try {
            foreach (Budget::query()->get(['year', 'version']) as $budget) {
                $add($budget->year, $budget->version);
            }
        } catch (Throwable) {
        }

        uasort($plans, fn (array $a, array $b) => strnatcmp($b[0], $a[0]) ?: strnatcmp($b[1], $a[1]));

        return array_values(array_map(
            fn (string $value) => ['value' => $value, 'label' => Aggregation::planLabel($value)],
            array_keys($plans)
        ));
    }

    public function summary(): array
    {
        $row = $this->base()
            ->selectRaw(
                'COUNT(*) AS item_count, SUM(budget_amount) AS budget_sum, '
                . 'COUNT(DISTINCT created_by_man_no) AS people_count, COUNT(DISTINCT bu_code) AS unit_count, '
                . 'MAX(created_at) AS last_submitted' . $this->kindColumns()
            )
            ->first();

        $summary = [
            'items' => (int)($row->item_count ?? 0),
            'budget' => (float)($row->budget_sum ?? 0),
            'people' => (int)($row->people_count ?? 0),
            'units' => (int)($row->unit_count ?? 0),
            'last' => $this->date($row->last_submitted ?? null),
            'kinds' => [],
        ];

        foreach (self::kinds() as $kind) {
            $summary['kinds'][$kind] = [
                'items' => (int)($row->{$kind . '_count'} ?? 0),
                'budget' => (float)($row->{$kind . '_budget'} ?? 0),
            ];
        }

        return $summary;
    }

    /**
     * One row per person who has submitted (uploaded or typed in) items.
     *
     * @return Collection<int, array>
     */
    public function people(): Collection
    {
        return $this->base()
            ->selectRaw(
                'created_by_man_no, created_by_name, MAX(created_by_bu_code) AS person_bu_code, '
                . 'MAX(created_by_bu_name) AS person_bu_name, MAX(created_by_directorate) AS person_directorate, '
                . 'COUNT(*) AS item_count, SUM(budget_amount) AS budget_sum, '
                . 'MIN(created_at) AS first_submitted, MAX(created_at) AS last_submitted' . $this->kindColumns()
            )
            ->groupBy('created_by_man_no', 'created_by_name')
            ->get()
            ->map(function ($row) {
                $recorded = filled($row->created_by_man_no) || filled($row->created_by_name);

                return array_merge([
                    'man_no' => $this->text($row->created_by_man_no),
                    'name' => $recorded ? ($this->text($row->created_by_name) ?? 'Name not recorded') : 'Not recorded (loaded by the system)',
                    'recorded' => $recorded,
                    'unit_code' => $this->text($row->person_bu_code),
                    'unit_name' => $this->text($row->person_bu_name),
                    'directorate' => $this->text($row->person_directorate),
                    'first' => $this->date($row->first_submitted),
                    'last' => $this->date($row->last_submitted),
                ], $this->figures($row));
            })
            ->values();
    }

    /**
     * One row per business unit the items were planned for (the unit on the item itself).
     *
     * @return Collection<int, array>
     */
    public function units(): Collection
    {
        return $this->base()
            ->whereNotNull('bu_code')
            ->selectRaw(
                'bu_code, MAX(bu_name) AS unit_name, COUNT(DISTINCT created_by_man_no) AS people_count, '
                . 'COUNT(*) AS item_count, SUM(budget_amount) AS budget_sum, MAX(created_at) AS last_submitted'
                . $this->kindColumns()
            )
            ->groupBy('bu_code')
            ->get()
            ->map(fn($row) => array_merge([
                'code' => $this->text($row->bu_code),
                'name' => $this->text($row->unit_name),
                'people' => (int)$row->people_count,
                'last' => $this->date($row->last_submitted),
            ], $this->figures($row)))
            ->values();
    }

    /**
     * Business units on the organogram that have no submission yet.
     * Empty when the organogram cannot be read (it lives on another database).
     *
     * @param  string[]  $submittedCodes
     * @return Collection<int, array{code: string, name: ?string}>
     */
    public function unitsWithoutSubmissions(array $submittedCodes): Collection
    {
        $submitted = array_flip(array_map(fn($code) => trim((string)$code), $submittedCodes));

        return collect(SubmissionTemplate::reference()['units'] ?? [])
            ->map(fn($unit) => ['code' => trim((string)($unit[0] ?? '')), 'name' => $this->text($unit[1] ?? null)])
            ->filter(fn($unit) => $unit['code'] !== '' && !isset($submitted[$unit['code']]))
            ->unique('code')
            ->sortBy('code', SORT_NATURAL)
            ->values();
    }

    /** True when the organogram list could be loaded, so "not submitted" can be trusted. */
    public function organogramAvailable(): bool
    {
        return !empty(SubmissionTemplate::reference()['units'] ?? []);
    }

    /** @return Collection<int, array> latest submissions, newest first */
    public function recent(int $limit = 15): Collection
    {
        return $this->base()
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->take($limit)
            ->get()
            ->map(function (Submission $row) {
                $kind = match (true) {
                    filled($row->article_code) => 'article',
                    filled($row->account_code) => 'account',
                    filled($row->project_code) => 'project',
                    default => 'other',
                };

                return [
                    'id' => $row->getKey(),
                    'kind' => $kind,
                    'code' => $this->text($row->{$kind . '_code'} ?? null),
                    'description' => $this->text($kind === 'article' ? ($row->article_description ?: $row->procurement_description) : $row->procurement_description),
                    'budget' => (float)$row->budget_amount,
                    'unit_code' => $this->text($row->bu_code),
                    'unit_name' => $this->text($row->bu_name),
                    'by' => $this->text($row->created_by_name),
                    'by_man_no' => $this->text($row->created_by_man_no),
                    'at' => $this->date($row->created_at),
                ];
            })
            ->values();
    }

    // ------------------------------------------------------------------ internals

    private function base(): Builder
    {
        return Submission::query()
            ->when(filled($this->plan), fn(Builder $query) => BudgetStamp::wherePlan($query, $this->plan))
            ->when(filled($this->directorate), fn(Builder $query) => $query->where('directorate', $this->directorate));
    }

    /** SUM(CASE ...) columns: item count and budget for each kind that exists on this database. */
    private function kindColumns(): string
    {
        $sql = '';

        foreach (self::kinds() as $kind) {
            $sql .= ", SUM(CASE WHEN {$kind}_code IS NOT NULL THEN 1 ELSE 0 END) AS {$kind}_count"
                . ", SUM(CASE WHEN {$kind}_code IS NOT NULL THEN budget_amount ELSE 0 END) AS {$kind}_budget";
        }

        return $sql;
    }

    private function figures($row): array
    {
        $figures = ['items' => (int)$row->item_count, 'budget' => (float)$row->budget_sum, 'kinds' => []];

        foreach (self::kinds() as $kind) {
            $figures['kinds'][$kind] = (int)($row->{$kind . '_count'} ?? 0);
        }

        return $figures;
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

        try {
            return Carbon::parse($value);
        } catch (Throwable) {
            return null;
        }
    }
}
