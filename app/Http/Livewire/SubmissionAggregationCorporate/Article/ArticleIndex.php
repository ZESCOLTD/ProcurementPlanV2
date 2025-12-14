<?php

namespace App\Http\Livewire\SubmissionAggregationCorporate\Article;

use App\Models\SubmissionAggregationCorporateArticle;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class ArticleIndex extends Component
{
    use WithPagination;

    public $searchTerm;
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
        $this->codeGroup = $codeGroup ?? null;
        $this->codeSubGroup = $codeSubGroup ?? null;
        $this->codeClass = $codeClass ?? null;
    }
    public function render()
    {
        $dataset = SubmissionAggregationCorporateArticle::query()
//            ->where('annual_tag', session()->get('current_budget'))
//            ->where('version', session()->get('version'))
            ->when($this->codeGroup, function ($query) {
                return $query
                    ->where('code_group', trim($this->codeGroup));
            })
            ->when($this->codeSubGroup, function ($query) {
                return $query
                    ->where('code_subgroup', trim($this->codeSubGroup));
            })
            ->when($this->codeClass, function ($query) {
                return $query
                    ->where('code_class', trim($this->codeClass));
            })
            ->when($this->searchTerm, function ($query) {
                return $query
                    ->where(DB::raw("LOWER(article_code)"), "LIKE", "%" . strtolower(trim($this->searchTerm)) . "%")
                    ->orWhere(DB::raw("LOWER(article_description)"), "LIKE", "%" . strtolower(trim($this->searchTerm)) . "%")
                    ;
            })
            ->paginate();

        return view('livewire.submission-aggregation-corporate.article.article-index',compact('dataset'));
    }
}
