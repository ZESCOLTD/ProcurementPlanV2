<?php

namespace App\Http\Livewire\Schedules\Article;

use App\Exports\ScheduleArticleExport;
use App\Models\ScheduleArticle;
use App\Models\ScheduleClass;
use App\Models\ScheduleGroup;
use App\Models\ScheduleSubGroup;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class ArticleIndex extends Component
{
    use WithPagination;

    public $searchTerm;
    public $searchTermGroup;
    public $searchTermSubGroup;
    public $searchTermClass;
    public $searchTermRefined;

    public $codeGroup;
    public $codeSubGroup;
    public $codeClass;

    public $groups;
    public $subgroups;
    public $classes;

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
        $this->searchTermGroup = null;
        $this->searchTermSubGroup = null;
        $this->searchTermRefined = null;

        $this->codeGroup = $codeGroup ?? null;
        $this->codeSubGroup = $codeSubGroup ?? null;
        $this->codeClass = $codeClass ?? null;
    }

    public function render()
    {

        $this->groups = ScheduleGroup::select(['code_group','code_group_description'])
//            ->where('annual_tag', session()->get('current_budget'))
//            ->where('version', session()->get('version'))
            ->orderBy('code_group')
            ->get();

        $this->subgroups = ScheduleSubGroup::select(['code_subgroup','code_sub_group_description'])
//            ->where('annual_tag', session()->get('current_budget'))
//            ->where('version', session()->get('version'))
            ->when($this->searchTermGroup, function ($query) {
                return $query
                    ->where('code_group', $this->searchTermGroup);
            })
            ->orderBy('code_subgroup')
            ->groupBy(['code_subgroup','code_sub_group_description'])
            ->get();

        $this->classes = ScheduleClass::select(['code_class','code_class_description'])
//            ->where('annual_tag', session()->get('current_budget'))
//            ->where('version', session()->get('version'))
            ->when($this->searchTermGroup, function ($query) {
                return $query
                    ->where('code_group', $this->searchTermGroup);
            })
            ->when($this->searchTermSubGroup, function ($query) {
                return $query
                    ->where('code_subgroup', $this->searchTermSubGroup);
            })
            ->orderBy('code_class')
            ->groupBy(['code_class','code_class_description'])
            ->get();


        $dataset = ScheduleArticle::query()
//            ->where('annual_tag', session()->get('current_budget'))
//            ->where('version', session()->get('version'))
            ->when($this->searchTermRefined, function ($query) {
                return $query
                    ->whereNull('updated_by_name')
                    ;
            })
            ->when($this->searchTermGroup, function ($query) {
                return $query
                    ->where('code_group', $this->searchTermGroup);
            })
            ->when($this->searchTermSubGroup, function ($query) {
                return $query
                    ->where('code_subgroup', $this->searchTermSubGroup);
            })
            ->when($this->searchTermClass, function ($query) {
                return $query
                    ->where('code_class', $this->searchTermClass);
            })
            ->when($this->searchTerm, function ($query) {
                return $query
                    ->orwhere(DB::raw("LOWER(article_code)"), "LIKE", "%" . strtolower(trim($this->searchTerm)) . "%")
                    ->orWhere(DB::raw("LOWER(article_description)"), "LIKE", "%" . strtolower(trim($this->searchTerm)) . "%")
                    ;
            })
            ->paginate();

        return view('livewire.schedules.article.article-index',compact('dataset'));
    }

    public function download()
    {
        $now = now()->format('M-Y');

        ini_set('memory_limit', '-1');
        return (new ScheduleArticleExport($this->searchTerm, $this->codeGroup, $this->codeSubGroup, $this->codeClass))->download("ProcurementPlanArticles-Schedules-{$now}.xlsx");
    }
}
