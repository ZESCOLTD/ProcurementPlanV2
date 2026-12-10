<?php

namespace App\Http\Livewire\Dashboard;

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
    public string $year = '';
    public string $search = '';
    public string $sort = 'items';

    protected $paginationTheme = 'bootstrap';

    protected $queryString = [
        'tab' => ['except' => 'people'],
        // No "except": an empty year means "All years" and has to survive a page reload, otherwise
        // it would fall back to the selected budget year.
        'year' => [],
    ];

    public function mount(): void
    {
        // Start on the budget year chosen on the Budget year page. A year in the address (including an
        // empty one for "All years") wins, so shared links and reloads keep what was picked.
        if (!request()->query->has('year')) {
            $this->year = $this->selectedYear();
        }

        $this->normalise();
    }

    /** The budget year picked on the Budget year page, or '' when none has been picked. */
    private function selectedYear(): string
    {
        return trim((string)session('current_budget'));
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingYear(): void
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

    /** Back to the default view: no search, and the selected budget year. */
    public function clearFilters(): void
    {
        $this->search = '';
        $this->year = $this->selectedYear();
        $this->resetPage();
    }

    public function showAllYears(): void
    {
        $this->year = '';
        $this->resetPage();
    }

    /** Throw away the cached insight figures so the next render reads fresh data. */
    public function refreshInsights(): void
    {
        SubmissionInsights::forget($this->year !== '' ? $this->year : null);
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

        $years = SubmissionActivity::years();

        // The selected budget year is always offered, even before anything has been submitted for it.
        $selected = $this->selectedYear();
        if ($selected !== '' && !in_array($selected, $years, true)) {
            $years[] = $selected;
            rsort($years, SORT_STRING);
        }

        if ($this->year !== '' && !in_array($this->year, $years, true)) {
            $this->year = $selected;
        }

        $activity = new SubmissionActivity($this->year ?: null);
        $summary = $activity->summary();
        $units = $activity->units();
        $missing = $activity->unitsWithoutSubmissions($units->pluck('code')->all());
        $organogram = $activity->organogramAvailable();

        $table = match ($this->tab) {
            'units' => $this->page($this->filter($units, ['code', 'name'])),
            'missing' => $this->page($this->filter($missing, ['code', 'name'])->values()),
            'recent' => null,
            default => $this->page($this->filter($activity->people(), ['name', 'man_no', 'unit_code', 'unit_name', 'directorate'])),
        };

        return view('livewire.dashboard.dashboard-index', [
            'summary' => $summary,
            'insights' => $summary['items'] > 0 ? SubmissionInsights::cached($this->year ?: null) : null,
            'kinds' => SubmissionActivity::kinds(),
            'years' => $years,
            'table' => $table,
            'recent' => $this->tab === 'recent' ? $activity->recent() : collect(),
            'missingCount' => $missing->count(),
            'organogram' => $organogram,
            'unitTotal' => $organogram ? $missing->count() + $units->count() : null,
            'hasFilters' => $this->search !== '' || $this->year !== $selected,
            'selectedYear' => $selected,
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
