<?php

namespace App\Http\Livewire\Accounts\Account;

use App\Models\AccountView;
use App\Models\ReportLineView;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class AccountIndex extends Component
{
    use WithPagination;

    public $searchTerm;

    public $reportingLineId;

    protected $paginationTheme = 'bootstrap';

    protected $queryString = [
        'searchTerm' => ['except' => '']
    ];

    public function mount($reportingLineId = null)
    {
        $this->searchTerm = null;
        $this->reportingLineId = $reportingLineId ?? null;
    }

    public function updatingSearchTerm()
    {
        $this->resetPage();
    }

    public function render()
    {
        $dataset = AccountView::query()
            ->where('annual_tag', session()->get('current_budget'))
            ->when($this->reportingLineId, function ($query) {
                return $query
                    ->where(DB::raw("LOWER(reporting_line_id)"), "LIKE", "%" . strtolower(trim($this->reportingLineId)) . "%")
                    ;
            })
            ->when($this->searchTerm, function ($query) {
                return $query
                    ->where(DB::raw("LOWER(account_code)"), "LIKE", "%" . strtolower(trim($this->searchTerm)) . "%")
                    ->orWhere(DB::raw("LOWER(account_name)"), "LIKE", "%" . strtolower(trim($this->searchTerm)) . "%")
                    ;
            })
            ->paginate();

        return view('livewire.accounts.account.account-index',compact('dataset'));
    }
}
