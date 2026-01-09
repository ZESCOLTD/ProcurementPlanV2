<?php

namespace App\Http\Livewire\AggregationCorporate\AccountCode;

use App\Models\Submission;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class AccountIndex extends Component
{
    use WithPagination;

    public $searchTerm;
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
            ->when($this->searchTerm, function ($query) {
                return $query
                    ->where(DB::raw("LOWER(account_code)"), "LIKE", "%" . strtolower(trim($this->searchTerm)) . "%")
//                    ->orWhere(DB::raw("LOWER(article_description)"), "LIKE", "%" . strtolower(trim($this->searchTerm)) . "%")
                    ;
            })
            ->when($this->searchTermBusinessUnit, function ($query) {
                return $query
                    ->where(DB::raw("LOWER(bu_code)"), "LIKE", "%" . strtolower(trim($this->searchTermBusinessUnit)) . "%")
//                    ->orWhere(DB::raw("LOWER(bu_name)"), "LIKE", "%" . strtolower(trim($this->searchTermBusinessUnit)) . "%")
                    ;
            })
            ->when($this->searchTermCostUnit, function ($query) {
                return $query
                    ->where(DB::raw("LOWER(cc_code)"), "LIKE", "%" . strtolower(trim($this->searchTermCostUnit)) . "%")
//                    ->orWhere(DB::raw("LOWER(cc_name)"), "LIKE", "%" . strtolower(trim($this->searchTermCostUnit)) . "%")
                    ;
            });


        $dataset = $query->clone()
            ->orderBy('account_code')
            ->paginate();

        $datasetStats = $query->clone();

        return view('livewire.aggregation-corporate.account-code.account-index',compact('dataset','datasetStats'));
    }
}
