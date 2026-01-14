<?php

namespace App\Http\Livewire\AggregationCorporate\Item;

use App\Exports\AggregationCorporateItemExport;
use App\Models\AggregationBUCCArticle;
use App\Models\AggregationCorporateItem;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class ItemIndex extends Component
{
    use WithPagination;

    public $searchTerm;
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
        $this->searchTermBudgetID = null;
        $this->searchTermDescription = null;
        $this->searchTermAssetCategory = null;
        $this->searchTermArticleCode = null;

        $this->codeGroup = $codeGroup ?? null;
        $this->codeSubGroup = $codeSubGroup ?? null;
        $this->codeClass = $codeClass ?? null;
        $this->codeArticle = $codeArticle ?? null;
    }

    public function render()
    {
        $dataset = AggregationBUCCArticle::query()
//            ->where('annual_tag', session()->get('current_budget'))
//            ->where('version', session()->get('version'))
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
            ->paginate();

        return view('livewire.aggregation-corporate.item.item-index',compact('dataset'));
    }

    public function download()
    {
        $now = now()->format('M-Y');

        ini_set('memory_limit', '-1');
        ini_set('max_execution_time', '-1');
        return (new AggregationCorporateItemExport($this->searchTerm, $this->codeGroup, $this->codeSubGroup, $this->codeClass, $this->codeArticle))->download("AggregationCorporateItem-{$now}.xlsx");
    }
}
