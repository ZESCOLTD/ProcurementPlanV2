<?php

namespace App\Http\Livewire\Submission\Project;

use App\Exports\SubmissionListExport;
use App\Http\Livewire\Submission\Concerns\FiltersSubmissions;
use App\Models\Submission;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

class ProjectIndex extends Component
{
    use WithPagination;
    use FiltersSubmissions;

    protected $paginationTheme = 'bootstrap';

    public function render()
    {
        $query = $this->filteredProjects();

        $dataset = $query->clone()->orderBy('id')->paginate();
        $budgetTotal = (float)$query->sum('budget_amount');
        $hasSearchFilters = $this->hasListFilters();

        return view('livewire.submission.project.project-index', compact('dataset', 'budgetTotal', 'hasSearchFilters') + $this->filterSummary());
    }

    /** Everything the filters match, not just the page on screen. */
    public function download()
    {
        return Excel::download(
            new SubmissionListExport($this->filteredProjects()->orderBy('id'), 'project'),
            'submission-projects-' . now()->format('Ymd-His') . '.xlsx'
        );
    }

    private function filteredProjects(): Builder
    {
        return $this->applyListFilters(
            Submission::query()->whereNotNull('project_code'),
            'project_code'
        );
    }
}
