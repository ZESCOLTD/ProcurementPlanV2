<?php

namespace App\Http\Livewire\Submission\All;

use App\Http\Livewire\Submission\Concerns\FiltersSubmissions;
use App\Support\SubmissionList;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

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
        $this->reset('searchTerm', 'searchTermBusinessUnit', 'searchTermCostUnit', 'searchTermDirectorate', 'searchTermStaff', 'searchType');
        $this->resetPage();
    }

    protected function exportKind(): string
    {
        return 'all';
    }

    protected function listFilters(): array
    {
        return [
            'search' => $this->searchTerm,
            'bu' => $this->searchTermBusinessUnit,
            'cc' => $this->searchTermCostUnit,
            'directorate' => $this->searchTermDirectorate,
            'staff' => $this->searchTermStaff,
            'type' => $this->searchType,
            'sort' => $this->sort,
        ];
    }

    public function render()
    {
        $query = SubmissionList::query('all', $this->listFilters());

        $dataset = SubmissionList::ordered($query->clone(), 'all', $this->sort)->paginate();
        $budgetTotal = (float)$query->sum('budget_amount');
        $hasSearchFilters = $this->hasListFilters();

        return view(
            'livewire.submission.all.all-index',
            compact('dataset', 'budgetTotal', 'hasSearchFilters') + $this->filterSummary() + ['types' => SubmissionList::allTypes()]
        );
    }

    protected function hasListFilters(): bool
    {
        return filled($this->searchType)
            || filled($this->searchTerm)
            || filled($this->searchTermBusinessUnit)
            || filled($this->searchTermCostUnit)
            || filled($this->searchTermDirectorate)
            || filled($this->searchTermStaff);
    }
}
