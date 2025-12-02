<?php

namespace App\Http\Livewire\AggregationBUCC\Class;

use App\Exports\AggregationDirectorateClassExport;
use App\Models\AggregationBUCCClass;
use App\Models\AggregationDirectorateClass;
use App\Models\BudgetSystem\Directorate;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class ClassIndex extends Component
{
    use WithPagination;

    public $searchTerm;
    public $directorates = [];
    public $searchTermBusinessUnit;
    public $searchTermCostUnit;
    public $codeGroup;
    public $codeSubGroup;

    protected $paginationTheme = 'bootstrap';

    protected $queryString = [
        'searchTerm' => ['except' => '']
    ];

    public function mount($codeGroup = null, $codeSubGroup = null)
    {
        $this->searchTerm = null;
        $this->searchTermBusinessUnit = null;
        $this->searchTermCostUnit = null;
        $this->codeGroup = $codeGroup ?? null;
        $this->codeSubGroup = $codeSubGroup ?? null;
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

        $dataset = AggregationBUCCClass::query()
            ->where('annual_tag', session()->get('current_budget'))
            ->where('version', session()->get('version'))
            ->when($this->codeGroup, function ($query) {
                return $query
                    ->where('code_group', $this->codeGroup);
            })
            ->when($this->codeSubGroup, function ($query) {
                return $query
                    ->where('code_subgroup', $this->codeSubGroup);
            })
            ->when($this->searchTerm, function ($query) {
                return $query
                    ->where(DB::raw("LOWER(code_class_description)"), "LIKE", "%" . strtolower(trim($this->searchTerm)) . "%");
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

        return view('livewire.aggregation-bu-cc.class.class-index', compact('dataset'));
    }

    public function download()
    {
        $now = now()->format('M-Y');

        ini_set('memory_limit', '-1');
        return (new AggregationDirectorateClassExport($this->searchTerm, $this->searchTermDirectorate, $this->codeGroup, $this->codeSubGroup))->download("AggregationDirectorateClass-{$now}.xlsx");
    }
}
