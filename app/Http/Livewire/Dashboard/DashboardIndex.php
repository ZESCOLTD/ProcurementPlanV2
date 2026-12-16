<?php

namespace App\Http\Livewire\Dashboard;

use App\Support\ActiveScope;
use App\Support\Aggregation;
use App\Support\Directorates;
use App\Support\SubmissionActivity;
use App\Support\SubmissionInsights;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Livewire\Component;
use Livewire\WithPagination;

class DashboardIndex extends Component
{
    use WithPagination;

    private const PER_PAGE = 15;
    private const TABS = ['people', 'units', 'missing', 'recent'];
    private const SORTS = ['items', 'budget', 'last', 'name'];

    public string $tab = 'people';
    public string $search = '';
    public string $sort = 'items';

    protected $paginationTheme = 'bootstrap';

    protected $queryString = [
        'tab' => ['except' => 'people'],
    ];

    // The plan and directorate come from the top bar (see ActiveScope), not from this page.

    public function mount(): void
    {
        $this->normalise();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatedTab(): void
    {
        $this->normalise();
        $this->search = '';
        $this->resetPage();
    }

    public function show(string $tab): void
    {
        $this->tab = $tab;
        $this->updatedTab();
    }

    public function sortBy(string $sort): void
    {
        $this->sort = in_array($sort, self::SORTS, true) ? $sort : 'items';
        $this->resetPage();
    }

    /** Back to the default view: no search. */
    public function clearFilters(): void
    {
        $this->search = '';
        $this->resetPage();
    }

    /** Throw away the cached insight figures so the next render reads fresh data. */
    public function refreshInsights(): void
    {
        SubmissionInsights::forget(ActiveScope::plan() ?: null, ActiveScope::directorate() ?: null);
    }

    private function normalise(): void
    {
        // Values arrive from the query string, so never trust them.
        if (!in_array($this->tab, self::TABS, true)) {
            $this->tab = 'people';
        }
        if (!in_array($this->sort, self::SORTS, true)) {
            $this->sort = 'items';
        }
    }

    public function render()
    {
        $this->normalise();

        $plan = ActiveScope::plan();
        $directorate = ActiveScope::directorate();

        $activity = new SubmissionActivity($plan ?: null, $directorate ?: null);
        $summary = $activity->summary();
        $units = $activity->units();
        $missing = $activity->unitsWithoutSubmissions($units->pluck('code')->all());
        $organogram = $activity->organogramAvailable();

        // Only the units of the chosen directorate can be "not submitted yet".
        if ($directorate !== '') {
            $missing = $missing->filter(fn (array $unit) => Directorates::forUnit($unit['code']) === $directorate)->values();
        }

        $table = match ($this->tab) {
            'units' => $this->page($this->filter($units, ['code', 'name'])),
            'missing' => $this->page($this->filter($missing, ['code', 'name'])->values()),
            'recent' => null,
            default => $this->page($this->filter($activity->people(), ['name', 'man_no', 'unit_code', 'unit_name', 'directorate'])),
        };

        return view('livewire.dashboard.dashboard-index', [
            'summary' => $summary,
            'insights' => $summary['items'] > 0 ? SubmissionInsights::cached($plan ?: null, $directorate ?: null) : null,
            'kinds' => SubmissionActivity::kinds(),
            'plan' => $plan,
            'planLabel' => Aggregation::planLabel($plan),
            'directorate' => $directorate,
            'table' => $table,
            'recent' => $this->tab === 'recent' ? $activity->recent() : collect(),
            'missingCount' => $missing->count(),
            'organogram' => $organogram,
            'unitTotal' => $organogram ? $missing->count() + $units->count() : null,
            'hasFilters' => $this->search !== '',
        ]);
    }

    /** Case-insensitive "contains" search across the given keys. */
    private function filter(Collection $rows, array $keys): Collection
    {
        $term = mb_strtolower(trim($this->search));

        if ($term !== '') {
            $rows = $rows->filter(function (array $row) use ($keys, $term) {
                foreach ($keys as $key) {
                    if (str_contains(mb_strtolower((string)($row[$key] ?? '')), $term)) {
                        return true;
                    }
                }

                return false;
            });
        }

        if ($this->tab === 'missing') {
            return $rows;
        }

        $value = match ($this->sort) {
            'budget' => fn(array $row) => $row['budget'],
            'last' => fn(array $row) => $row['last']?->getTimestamp() ?? 0,
            'name' => fn(array $row) => mb_strtolower((string)($row['name'] ?? $row['code'] ?? '')),
            default => fn(array $row) => $row['items'],
        };

        // Names read A-Z; every figure reads biggest / newest first.
        return $this->sort === 'name' ? $rows->sortBy($value) : $rows->sortByDesc($value);
    }

    private function page(Collection $rows): LengthAwarePaginator
    {
        $page = max(1, $this->getPage());

        return new LengthAwarePaginator(
            $rows->forPage($page, self::PER_PAGE)->values(),
            $rows->count(),
            self::PER_PAGE,
            $page,
            ['path' => request()->url()]
        );
    }
}
