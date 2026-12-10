<?php

namespace App\Http\Livewire\Submission\All;

use App\Exports\SubmissionListExport;
use App\Http\Livewire\Submission\Concerns\FiltersSubmissions;
use App\Http\Middleware\EnsureProjectSubmissionsReady;
use App\Models\Submission;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

/**
 * One list with every article, account and project submission together.
 */
class AllIndex extends Component
{
    use WithPagination;
    use FiltersSubmissions;

    protected $paginationTheme = 'bootstrap';

    /** Narrow the combined list to one type: article, account or project. Empty shows all. */
    #[Url(as: 'type', except: '')]
    public string $searchType = '';

    public function updatingSearchType(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('searchTerm', 'searchTermBusinessUnit', 'searchTermCostUnit', 'searchTermStaff', 'searchType');
        $this->resetPage();
    }

    public function render()
    {
        $query = $this->filteredSubmissions();

        $dataset = $query->clone()->orderBy('id')->paginate();
        $budgetTotal = (float)$query->sum('budget_amount');
        $hasSearchFilters = $this->hasListFilters();

        return view(
            'livewire.submission.all.all-index',
            compact('dataset', 'budgetTotal', 'hasSearchFilters') + $this->filterSummary() + ['types' => $this->types()]
        );
    }

    /** Everything the filters match, not just the page on screen. */
    public function download()
    {
        return Excel::download(
            new SubmissionListExport($this->filteredSubmissions()->orderBy('id'), 'all'),
            'submissions-all-' . now()->format('Ymd-His') . '.xlsx'
        );
    }

    protected function hasListFilters(): bool
    {
        return filled($this->searchType)
            || filled($this->searchTerm)
            || filled($this->searchTermBusinessUnit)
            || filled($this->searchTermCostUnit)
            || filled($this->searchTermStaff);
    }

    /** @return array<string,string> type => label, only the types this database can hold */
    private function types(): array
    {
        $types = ['article' => 'Articles', 'account' => 'Accounts'];

        if (EnsureProjectSubmissionsReady::isReady()) {
            $types['project'] = 'Projects';
        }

        return $types;
    }

    private function filteredSubmissions(): Builder
    {
        $columns = array_map(fn (string $type) => $type . '_code', array_keys($this->types()));

        $query = Submission::query();

        $selected = $this->searchType . '_code';

        if (filled($this->searchType) && in_array($selected, $columns, true)) {
            $query->whereNotNull($selected);
        } else {
            $query->where(function (Builder $inner) use ($columns) {
                foreach ($columns as $column) {
                    $inner->orWhereNotNull($column);
                }
            });
        }

        // The code box searches whichever code the row has.
        return $this->applyListFilters($query, 'COALESCE(' . implode(', ', $columns) . ')');
    }
}
