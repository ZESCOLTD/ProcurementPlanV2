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

        return view('livewire.budget.budget-index', [
            'dataset' => $dataset,
            'figures' => $this->figures($dataset->getCollection()),
            'currentYear' => session('current_budget'),
            'currentVersion' => session('version'),
            'canAdd' => Access::allows(Auth::user(), 'budgets.manage'),
        ]);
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
                ->selectRaw("{$yearSql} AS year_tag, {$versionSql} AS plan_version, COUNT(*) AS item_count, SUM(budget_amount) AS budget_sum")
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
            ];
        }

        return $figures;
    }
}
