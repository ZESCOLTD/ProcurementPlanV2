<?php

namespace App\Http\Livewire\AggregationBUCC\Item;

use App\Exports\AggregationDirectorateItemExport;
use App\Models\AggregationBUCCItem;
use App\Models\AggregationDirectorateItem;
use App\Models\BudgetSystem\Directorate;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class ItemIndex extends Component
{
    use WithPagination;

    public $searchTerm;
    public $directorates = [];
    public $searchTermBusinessUnit;
    public $searchTermCostUnit;

    public $searchTermBudgetID;
    public $searchTermDescription;
    public $searchTermAssetCategory;
    public $searchTermArticleCode;

    public $codeGroup;
    public $codeSubGroup;
    public $codeClass;
    public $codeArticle;

    protected $paginationTheme = 'bootstrap';

    protected $queryString = [
        'searchTerm' => ['except' => '']
    ];

    public function updatingSearchTerm()
    {
        $this->resetPage();
    }

    public function updatingSearchTermArticleCode()
    {
        $this->resetPage();
    }

    public function updatingSearchTermDescription()
    {
        $this->resetPage();
    }

    public function mount($codeGroup = null, $codeSubGroup = null, $codeClass = null, $codeArticle = null)
    {
        $this->searchTerm = null;
        $this->searchTermBusinessUnit = null;
        $this->searchTermCostUnit = null;

        $this->searchTermDescription = null;
        $this->searchTermArticleCode = null;

        $this->codeGroup = $codeGroup ?? null;
        $this->codeSubGroup = $codeSubGroup ?? null;
        $this->codeClass = $codeClass ?? null;
        $this->codeArticle = $codeArticle ?? null;
    }

    public function render()
    {
//        $this->directorates = Directorate::query()
//            ->select('name')
//            ->groupBy('name')
//            ->get();

        $dataset = AggregationBUCCItem::query()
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
            ->when($this->codeClass, function ($query) {
                return $query
                    ->where('code_class', $this->codeClass);
            })
            ->when($this->codeArticle, function ($query) {
                return $query
                    ->where('article_code', $this->codeArticle);
            })
            ->when($this->searchTerm, function ($query) {
                return $query
                    ->orWhere(DB::raw("LOWER(article_code)"), "LIKE", "%" . strtolower(trim($this->searchTerm)) . "%")
                    ->orWhere(DB::raw("LOWER(article_description)"), "LIKE", "%" . strtolower(trim($this->searchTerm)) . "%")
                    ;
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

        return view('livewire.aggregation-bu-cc.item.item-index',compact('dataset'));
    }

    public function download()
    {
        $now = now()->format('M-Y');

        ini_set('memory_limit', '-1');
        ini_set('max_execution_time', '-1');
        return (new AggregationDirectorateItemExport($this->searchTerm,$this->searchTermDirectorate, $this->codeGroup, $this->codeSubGroup, $this->codeClass, $this->codeArticle))->download("AggregationDirectorateItem-{$now}.xlsx");
    }
}
