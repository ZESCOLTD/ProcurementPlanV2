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
        $query = SubmissionAggregationCorporateArticle::query()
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
                    ->where(function ($query) {
                        $searchTerm = "%" . strtolower(trim($this->searchTerm)) . "%";

                        $query
                            ->where(DB::raw("LOWER(article_code)"), "LIKE", $searchTerm)
                            ->orWhere(DB::raw("LOWER(article_description)"), "LIKE", $searchTerm);
                    });
            });

        $summary = [
            'articles' => (clone $query)->count(DB::raw('DISTINCT article_code')),
            'classes' => (clone $query)->count(DB::raw('DISTINCT code_class')),
            'groups' => (clone $query)->count(DB::raw('DISTINCT code_group')),
            'quantity' => (clone $query)->sum('quantity'),
            'budget' => (clone $query)->sum('budget_amount'),
            'annual_tags' => (clone $query)->count(DB::raw('DISTINCT annual_tag')),
        ];

        $dataset = (clone $query)
            ->orderBy('code_group')
            ->orderBy('code_subgroup')
            ->orderBy('code_class')
            ->orderBy('article_code')
            ->paginate();

        return view('livewire.submission-aggregation-corporate.article.article-index', compact('dataset', 'summary'));
    }
}
