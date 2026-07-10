<?php

namespace App\Http\Livewire\SubmissionAggregationCorporate\Class;

use App\Models\SubmissionAggregationCorporateArticle;
use App\Models\SubmissionAggregationCorporateClass;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class ClassIndex extends Component
{
    use WithPagination;

    public $searchTerm;

    public $groupDescription;

    public $subGroupDescription;

    public $classDescription;

    public $codeGroup;

    public $codeSubGroup;

    public $selectedClass = [];

    public $selectedClassArticles = [];

    public $selectedClassArticleSummary = [];

    protected $paginationTheme = 'bootstrap';

    protected $queryString = [
        'searchTerm' => ['except' => ''],
        'groupDescription' => ['except' => ''],
        'subGroupDescription' => ['except' => ''],
        'classDescription' => ['except' => ''],
    ];

    public function mount($codeGroup = null, $codeSubGroup = null)
    {
        $this->searchTerm = null;
        $this->groupDescription = null;
        $this->subGroupDescription = null;
        $this->classDescription = null;
        $this->codeGroup = $codeGroup ?? null;
        $this->codeSubGroup = $codeSubGroup ?? null;
        $this->selectedClass = [];
        $this->selectedClassArticles = [];
        $this->selectedClassArticleSummary = [];
    }

    public function updatingSearchTerm()
    {
        $this->resetPage();
    }

    public function updatingGroupDescription()
    {
        $this->resetPage();
    }

    public function updatingSubGroupDescription()
    {
        $this->resetPage();
    }

    public function updatingClassDescription()
    {
        $this->resetPage();
    }

    public function showArticles($codeGroup, $codeSubGroup, $codeClass, $codeClassDescription = null)
    {
        $query = SubmissionAggregationCorporateArticle::query()
            ->where('code_group', trim($codeGroup))
            ->where('code_subgroup', trim($codeSubGroup))
            ->where('code_class', trim($codeClass));

        $this->selectedClassArticleSummary = [
            'articles' => (clone $query)->count(DB::raw('DISTINCT article_code')),
            'quantity' => (clone $query)->sum('quantity'),
            'budget' => (clone $query)->sum('budget_amount'),
        ];

        $this->selectedClassArticles = (clone $query)
            ->orderBy('article_code')
            ->get([
                'annual_tag',
                'version',
                'code_group',
                'code_group_description',
                'code_subgroup',
                'code_sub_group_description',
                'code_class',
                'code_class_description',
                'article_code',
                'article_description',
                'unit_of_measure',
                'quantity',
                'budget_amount',
            ])
            ->map(function ($article) {
                return [
                    'annual_tag' => $article->annual_tag,
                    'version' => $article->version,
                    'code_group' => $article->code_group,
                    'code_group_description' => $article->code_group_description,
                    'code_subgroup' => $article->code_subgroup,
                    'code_sub_group_description' => $article->code_sub_group_description,
                    'code_class' => $article->code_class,
                    'code_class_description' => $article->code_class_description,
                    'article_code' => $article->article_code,
                    'article_description' => $article->article_description,
                    'unit_of_measure' => $article->unit_of_measure,
                    'quantity' => $article->quantity,
                    'budget_amount' => $article->budget_amount,
                ];
            })
            ->toArray();

        $firstArticle = $this->selectedClassArticles[0] ?? [];
        $this->selectedClass = [
            'code_group' => $codeGroup,
            'code_group_description' => $firstArticle['code_group_description'] ?? null,
            'code_subgroup' => $codeSubGroup,
            'code_sub_group_description' => $firstArticle['code_sub_group_description'] ?? null,
            'code_class' => $codeClass,
            'code_class_description' => $codeClassDescription ?: ($firstArticle['code_class_description'] ?? null),
        ];

        $this->dispatch('show-class-articles-modal');
    }

    public function render()
    {
        $classDescription = $this->classDescription ?: $this->searchTerm;

        $query = SubmissionAggregationCorporateClass::query()
            ->when($this->codeGroup, function ($query) {
                return $query
                    ->where('code_group', trim($this->codeGroup));
            })
            ->when($this->codeSubGroup, function ($query) {
                return $query
                    ->where('code_subgroup', trim($this->codeSubGroup));
            })
            ->when($this->groupDescription, function ($query) {
                return $query
                    ->where(DB::raw('LOWER(code_group_description)'), 'LIKE', '%'.strtolower(trim($this->groupDescription)).'%');
            })
            ->when($this->subGroupDescription, function ($query) {
                return $query
                    ->where(DB::raw('LOWER(code_sub_group_description)'), 'LIKE', '%'.strtolower(trim($this->subGroupDescription)).'%');
            })
            ->when($classDescription, function ($query) use ($classDescription) {
                return $query
                    ->where(DB::raw('LOWER(code_class_description)'), 'LIKE', '%'.strtolower(trim($classDescription)).'%');
            });

        $summary = [
            'classes' => (clone $query)->count(DB::raw('DISTINCT code_class')),
            'groups' => (clone $query)->count(DB::raw('DISTINCT code_group')),
            'subgroups' => (clone $query)->count(DB::raw('DISTINCT code_subgroup')),
            'quantity' => (clone $query)->sum('quantity'),
            'budget' => (clone $query)->sum('budget_amount'),
            'annual_tags' => (clone $query)->count(DB::raw('DISTINCT annual_tag')),
        ];

        $dataset = (clone $query)
            ->orderBy('code_group')
            ->orderBy('code_subgroup')
            ->orderBy('code_class')
            ->paginate();

        return view('livewire.submission-aggregation-corporate.class.class-index', compact('dataset', 'summary'));
    }
}
