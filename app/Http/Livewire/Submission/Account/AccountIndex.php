<?php

namespace App\Http\Livewire\Submission\Account;

use App\Http\Livewire\Submission\Concerns\FiltersSubmissions;
use App\Support\SubmissionList;
use Livewire\Component;
use Livewire\WithPagination;

class AccountIndex extends Component
{
    use WithPagination;
    use FiltersSubmissions;

    protected $paginationTheme = 'bootstrap';

    protected function exportKind(): string
    {
        return 'account';
    }

    public function render()
    {
        $query = SubmissionList::query('account', $this->listFilters());

        $dataset = SubmissionList::ordered($query->clone(), 'account', $this->sort)->paginate();
        $budgetTotal = (float)$query->sum('budget_amount');
        $hasSearchFilters = $this->hasListFilters();

        return view('livewire.submission.account.account-index', compact('dataset', 'budgetTotal', 'hasSearchFilters') + $this->filterSummary());
    }
}
