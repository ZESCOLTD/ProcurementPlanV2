<?php

namespace App\Http\Livewire\Submission\Project;

use App\Models\Submission;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class ProjectIndex extends Component
{
    use WithPagination;

    public $searchTerm;
    public $searchTermBusinessUnit;
    public $searchTermCostUnit;

    protected $paginationTheme = 'bootstrap';

    protected $queryString = [
        'searchTerm' => ['except' => ''],
    ];

    public function updatingSearchTerm()
    {
        $this->resetPage();
    }

    public function updatingSearchTermBusinessUnit()
    {
        $this->resetPage();
    }

    public function updatingSearchTermCostUnit()
    {
        $this->resetPage();
    }

    public function clearFilters()
    {
        $this->reset('searchTerm', 'searchTermBusinessUnit', 'searchTermCostUnit');
        $this->resetPage();
    }

    private function like(string $column, $term)
    {
        return fn(Builder $query) => $query->where(DB::raw("LOWER({$column})"), 'LIKE', '%' . mb_strtolower(trim((string)$term)) . '%');
    }

    public function render()
    {
        $query = Submission::query()
            ->whereNotNull('project_code')
            ->when(filled($this->searchTerm), $this->like('project_code', $this->searchTerm))
            ->when(filled($this->searchTermBusinessUnit), $this->like('bu_code', $this->searchTermBusinessUnit))
            ->when(filled($this->searchTermCostUnit), $this->like('cc_code', $this->searchTermCostUnit));

        $dataset = $query->clone()->orderBy('id')->paginate();
        $budgetTotal = (float)$query->sum('budget_amount');
        $hasSearchFilters = filled($this->searchTerm)
            || filled($this->searchTermBusinessUnit)
            || filled($this->searchTermCostUnit);

        return view('livewire.submission.project.project-index', compact('dataset', 'budgetTotal', 'hasSearchFilters'));
    }
}
