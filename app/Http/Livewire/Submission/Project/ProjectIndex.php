<?php

namespace App\Http\Livewire\Submission\Project;

use App\Http\Livewire\Submission\Concerns\FiltersSubmissions;
use App\Support\SubmissionList;
use Livewire\Component;
use Livewire\WithPagination;

class ProjectIndex extends Component
{
    use WithPagination;
    use FiltersSubmissions;

    protected $paginationTheme = 'bootstrap';

    protected function exportKind(): string
    {
        return 'project';
    }

    public function render()
    {
        $query = SubmissionList::query('project', $this->listFilters());

        $dataset = SubmissionList::ordered($query->clone(), 'project', $this->sort)->paginate();
        $budgetTotal = (float)$query->sum('budget_amount');
        $hasSearchFilters = $this->hasListFilters();

        return view('livewire.submission.project.project-index', compact('dataset', 'budgetTotal', 'hasSearchFilters') + $this->filterSummary());
    }
}
