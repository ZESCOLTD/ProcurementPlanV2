<?php

namespace App\Http\Livewire\AggregationCorporate\Article;

use App\Exports\AggregationCorporateArticleExport;
use App\Models\AggregationCorporateArticle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class ArticleIndex extends Component
{
    use WithPagination;

    public $searchTerm = '';
    public $codeGroup;
    public $codeSubGroup;
    public $codeClass;

    protected $paginationTheme = 'bootstrap';

    protected $queryString = [
        'searchTerm' => ['except' => ''],
    ];

    public function updatingSearchTerm()
    {
        $this->resetPage();
    }

    public function mount($codeGroup = null, $codeSubGroup = null, $codeClass = null)
    {
        $this->codeGroup = $codeGroup;
        $this->codeSubGroup = $codeSubGroup;
        $this->codeClass = $codeClass;
    }

    public function clearFilters()
    {
        $this->searchTerm = '';
        $this->resetPage();
    }

    private function query(): Builder
    {
        $term = trim((string)$this->searchTerm);

        return AggregationCorporateArticle::query()
            ->when(filled($this->codeGroup), fn($query) => $query->where('code_group', trim($this->codeGroup)))
            ->when(filled($this->codeSubGroup), fn($query) => $query->where('code_subgroup', trim($this->codeSubGroup)))
            ->when(filled($this->codeClass), fn($query) => $query->where('code_class', trim($this->codeClass)))
            ->when($term !== '', function ($query) use ($term) {
                $like = '%' . mb_strtolower($term) . '%';

                // Grouped, so the OR cannot escape the group / subgroup / class filters above.
                $query->where(function ($search) use ($like) {
                    $search->where(DB::raw('LOWER(article_code)'), 'LIKE', $like)
                        ->orWhere(DB::raw('LOWER(article_description)'), 'LIKE', $like);
                });
            });
    }

    public function render()
    {
        $query = $this->query();

        $budgetTotal = (float)$query->clone()->sum('budget_amount');

        $dataset = $query
            ->orderBy('code_group')
            ->orderBy('code_subgroup')
            ->orderBy('code_class')
            ->orderBy('article_code')
            ->paginate(15);

        return view('livewire.aggregation-corporate.article.article-index', [
            'dataset' => $dataset,
            'budgetTotal' => $budgetTotal,
            'hasSearchFilters' => filled(trim((string)$this->searchTerm)),
        ]);
    }

    public function download()
    {
        $now = now()->format('M-Y');

        ini_set('memory_limit', '-1');

        return (new AggregationCorporateArticleExport($this->searchTerm, $this->codeGroup, $this->codeSubGroup, $this->codeClass))
            ->download("AggregationCorporateArticle-{$now}.xlsx");
    }
}
