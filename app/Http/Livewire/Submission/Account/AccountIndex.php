<?php

namespace App\Http\Livewire\Submission\Account;

use App\Exports\SubmissionListExport;
use App\Http\Livewire\Submission\Concerns\FiltersSubmissions;
use App\Models\Submission;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

class AccountIndex extends Component
{
    use WithPagination;
    use FiltersSubmissions;

    protected $paginationTheme = 'bootstrap';

    public function render()
    {
        $query = $this->filteredAccounts();

        $dataset = $query->clone()->orderBy('id')->paginate();
        $budgetTotal = (float)$query->sum('budget_amount');
        $hasSearchFilters = $this->hasListFilters();

        return view('livewire.submission.account.account-index', compact('dataset', 'budgetTotal', 'hasSearchFilters') + $this->filterSummary());
    }

    /** Everything the filters match, not just the page on screen. */
    public function download()
    {
        return Excel::download(
            new SubmissionListExport($this->filteredAccounts()->orderBy('id'), 'account'),
            'submission-accounts-' . now()->format('Ymd-His') . '.xlsx'
        );
    }

    private function filteredAccounts(): Builder
    {
        return $this->applyListFilters(
            Submission::query()->whereNotNull('account_code'),
            'account_code'
        );
    }
}
