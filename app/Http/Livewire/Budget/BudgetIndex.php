<?php

namespace App\Http\Livewire\Budget;

use App\Models\Budget;
use App\Models\Submission;
use App\Support\Access;
use App\Support\BudgetStamp;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

/**
 * Pick the budget year (and plan version) the rest of the app works on. The choice is kept in the
 * session as `current_budget` and `version`, which every submission and aggregation screen reads.
 */
class BudgetIndex extends Component
{
    use WithPagination;

    private const PER_PAGE = 12;

    public string $searchTerm = '';

    protected $paginationTheme = 'bootstrap';

    protected $queryString = [
        'searchTerm' => ['except' => ''],
    ];

    public function updatingSearchTerm(): void
    {
        $this->resetPage();
    }

    /**
     * Use this budget from now on. Only the id comes from the browser; year and version are read
     * back from the database, so they cannot be tampered with.
     */
    public function select(int $id)
    {
        $budget = Budget::query()->find($id);

        abort_if(! $budget, 404);

        session()->put([
            'current_budget' => $budget->year,
            'version' => $budget->version,
        ]);

        return redirect()
            ->route('submission.article.index')
            ->with('message', 'You are now working on the ' . $budget->year . ' plan, version ' . $budget->version . '.');
    }

    public function render()
    {
        $term = strtolower(trim($this->searchTerm));

        $dataset = Budget::query()
            ->when($term !== '', function ($query) use ($term) {
                $like = '%' . $term . '%';

                $query->where(function ($inner) use ($like) {
                    $inner->where(DB::raw('LOWER(year)'), 'LIKE', $like)
                        ->orWhere(DB::raw('LOWER(name)'), 'LIKE', $like);
                });
            })
            ->orderBy('year', 'desc')
            ->orderBy('version', 'desc')
            ->paginate(self::PER_PAGE);

        $figures = $this->figures($dataset->getCollection());
        $currentYear = session('current_budget');
        $currentVersion = session('version');

        return view('livewire.budget.budget-index', [
            'dataset' => $dataset,
            'figures' => $figures,
            'latestVersions' => $this->latestVersions($dataset->getCollection()),
            'currentYear' => $currentYear,
            'currentVersion' => $currentVersion,
            'currentStats' => $figures[trim((string)$currentYear) . '|' . trim((string)$currentVersion)] ?? null,
            'thisYear' => (string)now()->year,
            'canAdd' => Access::allows(Auth::user(), 'budgets.manage'),
        ]);
    }

    /**
     * The highest version of each year shown, so the newest plan of a year can be marked. Looked up
     * across all versions of the year, not just the ones on this page.
     *
     * @return array<string, string> year => highest version
     */
    private function latestVersions($budgets): array
    {
        $years = $budgets->pluck('year')->filter(fn($year) => filled($year))->unique()->values()->all();

        if ($years === []) {
            return [];
        }

        try {
            return Budget::query()
                ->whereIn('year', $years)
                ->selectRaw('year AS plan_year, MAX(version) AS top_version')
                ->groupByRaw('year')
                ->get()
                ->mapWithKeys(fn($row) => [trim((string)$row->plan_year) => trim((string)$row->top_version)])
                ->all();
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * Items and budget already submitted per year and version, so people can see which plan has
     * data before choosing it. Grouped in SQL and read with get() (Oracle cannot page a grouped
     * query through the framework paginator). A failure here only hides the figures.
     *
     * @return array<string, array{items:int, budget:float}> keyed "year|version"
     */
    private function figures($budgets): array
    {
        $years = $budgets->pluck('year')
            ->filter(fn($year) => filled($year))
            ->map(fn($year) => (string)$year)
            ->unique()
            ->values()
            ->all();

        if ($years === []) {
            return [];
        }

        try {
            $yearSql = BudgetStamp::yearExpression();
            $versionSql = BudgetStamp::versionExpression();

            $rows = Submission::query()
                ->whereIn(DB::raw($yearSql), $years)
                ->selectRaw("{$yearSql} AS year_tag, {$versionSql} AS plan_version, COUNT(*) AS item_count, SUM(budget_amount) AS budget_sum, MAX(created_at) AS last_at")
                ->groupByRaw("{$yearSql}, {$versionSql}")
                ->get();
        } catch (Throwable) {
            return [];
        }

        $figures = [];

        foreach ($rows as $row) {
            $key = trim((string)$row->year_tag) . '|' . trim((string)$row->plan_version);

            $figures[$key] = [
                'items' => (int)$row->item_count,
                'budget' => (float)$row->budget_sum,
                'last' => $this->lastActivity($row->last_at ?? null),
            ];
        }

        return $figures;
    }

    /** "3 days ago" style text for the newest submission of a plan; null when unknown. */
    private function lastActivity(mixed $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        try {
            return \Illuminate\Support\Carbon::parse($value)->diffForHumans();
        } catch (Throwable) {
            return null;
        }
    }
}
