<?php

namespace App\Http\Livewire\AggregationBUCC\Article;

use App\Exports\AggregationBUCCArticleExport;
use App\Exports\AggregationDirectorateArticleExport;
use App\Models\AggregationBUCCArticle;
use App\Models\AggregationDirectorateArticle;
use App\Models\BudgetSystem\Directorate;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class ArticleIndex extends Component
{
    use WithPagination;

    public $searchTerm;
    public $directorates = [];
    public $searchTermBusinessUnit;
    public $searchTermCostUnit;

    public $codeGroup;
    public $codeSubGroup;
    public $codeClass;

    protected $paginationTheme = 'bootstrap';

    protected $queryString = [
        'searchTerm' => ['except' => '']
    ];

    public function updatingSearchTerm()
    {
        $this->resetPage();
    }

    public function mount($codeGroup = null, $codeSubGroup = null, $codeClass = null)
    {
        $this->searchTerm = null;
        $this->searchTermBusinessUnit = null;
        $this->searchTermCostUnit = null;

        $this->codeGroup = $codeGroup ?? null;
        $this->codeSubGroup = $codeSubGroup ?? null;
        $this->codeClass = $codeClass ?? null;
    }

    public function render()
    {
//        $this->directorates = Directorate::query()
//            ->select('name')
//            ->groupBy('name')
//            ->get();

        $dataset = AggregationBUCCArticle::query()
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
            ->when($this->searchTerm, function ($query) {
                return $query
                    ->where(DB::raw("LOWER(article_code)"), "LIKE", "%" . strtolower(trim($this->searchTerm)) . "%")
                    ->orWhere(DB::raw("LOWER(article_description)"), "LIKE", "%" . strtolower(trim($this->searchTerm)) . "%")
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
            })
            ->paginate();

        return view('livewire.aggregation-bu-cc.article.article-index',compact('dataset'));
    }

    public function download()
    {
        $now = now()->format('M-Y');

        ini_set('memory_limit', '-1');
        ini_set('max_execution_time', '-1');
        set_time_limit(0); // Prevent script timeout

        return (new AggregationBUCCArticleExport($this->searchTerm, $this->searchTermBusinessUnit,$this->searchTermCostUnit, $this->codeGroup, $this->codeSubGroup, $this->codeClass))->download("AggregationBUCCArticle-{$now}.xlsx");
    }
}
