<?php

namespace App\Http\Livewire\AggregationBUCC\Group;

use App\Exports\AggregationDirectorateGroupExport;
use App\Models\AggregationBUCCGroup;
use App\Models\AggregationDirectorateGroup;
use App\Models\BudgetSystem\Directorate;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;
use function Laravel\Prompts\select;

class GroupIndex extends Component
{
    use WithPagination;

    public $searchTerm;
    public $searchTermBusinessUnit;
    public $searchTermCostUnit;

    protected $paginationTheme = 'bootstrap';

    protected $queryString = [
        'searchTerm' => ['except' => '']
    ];

    public function mount()
    {
        $this->searchTerm = null;
        $this->searchTermBusinessUnit = null;
        $this->searchTermCostUnit = null;
    }

    public function updatingSearchTerm()
    {
        $this->resetPage();
    }

    public function render()
    {
//        $this->directorates = Directorate::query()
//            ->select('name')
//            ->groupBy('name')
//            ->get();

        $dataset = AggregationBUCCGroup::query()
            ->where('annual_tag', session()->get('current_budget'))
            ->where('version', session()->get('version'))
            ->when($this->searchTerm, function ($query) {
                return $query
                    ->where(DB::raw("LOWER(code_group_description)"), "LIKE", "%" . strtolower(trim($this->searchTerm)) . "%");
            })
            ->when($this->searchTermBusinessUnit, function ($query) {
                return $query
                    ->where(DB::raw("LOWER(bu_code)"), "LIKE", "%" . strtolower(trim($this->searchTermBusinessUnit)) . "%")
                    ->orWhere(DB::raw("LOWER(bu_name)"), "LIKE", "%" . strtolower(trim($this->searchTermBusinessUnit)) . "%")
                    ;
            })
            ->when($this->searchTermCostUnit, function ($query) {
                return $query
                    ->where(DB::raw("LOWER(cc_code)"), "LIKE", "%" . strtolower(trim($this->searchTermCostUnit)) . "%")
                    ->orWhere(DB::raw("LOWER(cc_name)"), "LIKE", "%" . strtolower(trim($this->searchTermCostUnit)) . "%")
                    ;
            })
            ->paginate();

        return view('livewire.aggregation-bu-cc.group.group-index', compact('dataset'));
    }

    public function download()
    {
        $now = now()->format('M-Y');

        ini_set('memory_limit', '-1');
        return (new AggregationDirectorateGroupExport($this->searchTerm,$this->searchTermDirectorate))->download("AggregationDirectorateGroup-{$now}.xlsx");
    }
}
