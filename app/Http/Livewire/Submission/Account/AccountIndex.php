<?php

namespace App\Http\Livewire\Submission\Account;

use App\Models\Submission;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class AccountIndex extends Component
{
    use WithPagination;

    public $searchTerm;
    public $directorates = [];
    public $searchTermAccountCode;
    public $searchTermBusinessUnit;
    public $searchTermCostUnit;



    protected $paginationTheme = 'bootstrap';

    protected $queryString = [
        'searchTerm' => ['except' => '']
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

    public function mount()
    {
        $this->searchTerm = null;
        $this->searchTermBusinessUnit = null;
        $this->searchTermCostUnit = null;

        $this->searchTermAccountCode =  null;
    }
    public function render()
    {
        $query = Submission::query()
            ->whereNotNull('account_code')
//            ->where('annual_tag', session()->get('current_budget'))
//            ->where('version', session()->get('version'))
//            ->when($this->codeGroup, function ($query) {
//                return $query
//                    ->where('code_group', $this->codeGroup);
//            })
//            ->when($this->codeSubGroup, function ($query) {
//                return $query
//                    ->where('code_subgroup', $this->codeSubGroup);
//            })
//            ->when($this->codeClass, function ($query) {
//                return $query
//                    ->where('code_class', $this->codeClass);
//            })
            ->when(filled($this->searchTerm), function ($query) {
                return $query
                    ->where(DB::raw("LOWER(account_code)"), "LIKE", "%" . strtolower(trim($this->searchTerm)) . "%")
//                    ->orWhere(DB::raw("LOWER(article_description)"), "LIKE", "%" . strtolower(trim($this->searchTerm)) . "%")
                    ;
            })
            ->when(filled($this->searchTermBusinessUnit), function ($query) {
                return $query
                    ->where(DB::raw("LOWER(bu_code)"), "LIKE", "%" . strtolower(trim($this->searchTermBusinessUnit)) . "%")
//                    ->orWhere(DB::raw("LOWER(bu_name)"), "LIKE", "%" . strtolower(trim($this->searchTermBusinessUnit)) . "%")
                    ;
            })
            ->when(filled($this->searchTermCostUnit), function ($query) {
                return $query
                    ->where(DB::raw("LOWER(cc_code)"), "LIKE", "%" . strtolower(trim($this->searchTermCostUnit)) . "%")
//                    ->orWhere(DB::raw("LOWER(cc_name)"), "LIKE", "%" . strtolower(trim($this->searchTermCostUnit)) . "%")
                    ;
            });

        $dataset = $query->clone()->orderBy('id')->paginate();
        $budgetTotal = $query->sum('budget_amount');
        $hasSearchFilters = filled($this->searchTerm)
            || filled($this->searchTermBusinessUnit)
            || filled($this->searchTermCostUnit);

        return view('livewire.submission.account.account-index', compact('dataset', 'budgetTotal', 'hasSearchFilters'));
    }
}
