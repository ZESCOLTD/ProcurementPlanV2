<?php

namespace App\Http\Livewire\AggregationCorporate\Concerns;

use App\Exports\AggregationCorporateExport;
use App\Support\CorporateAggregation;
use Livewire\Attributes\Url;
use Maatwebsite\Excel\Facades\Excel;

/**
 * What the five corporate aggregation pages share. The component names its level() and uses
 * WithPagination itself; the table and the Excel download are both built by CorporateAggregation.
 */
trait ListsCorporateAggregation
{
    /** One value or several (see ListFilter), matched against the level's code and description. */
    #[Url(except: '')]
    public string $searchTerm = '';

    /** One plan, "year|version". Empty shows every plan. */
    #[Url(as: 'plan', except: '')]
    public string $plan = '';

    public ?string $codeGroup = null;

    public ?string $codeSubGroup = null;

    public ?string $codeClass = null;

    public ?string $codeArticle = null;

    protected $paginationTheme = 'bootstrap';

    abstract protected function level(): string;

    public function mount($codeGroup = null, $codeSubGroup = null, $codeClass = null, $codeArticle = null): void
    {
        $this->codeGroup = $codeGroup;
        $this->codeSubGroup = $codeSubGroup;
        $this->codeClass = $codeClass;
        $this->codeArticle = $codeArticle;
    }

    public function updatingSearchTerm(): void
    {
        $this->resetPage();
    }

    public function updatingPlan(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset($this->filterProperties());
        $this->resetPage();
    }

    /** Properties that hold a filter box. A page with more boxes adds its own. */
    protected function filterProperties(): array
    {
        return ['searchTerm', 'plan'];
    }

    protected function filters(): array
    {
        return ['search' => $this->searchTerm, 'plan' => $this->plan];
    }

    protected function scope(): array
    {
        return [
            'codeGroup' => $this->codeGroup,
            'codeSubGroup' => $this->codeSubGroup,
            'codeClass' => $this->codeClass,
            'codeArticle' => $this->codeArticle,
        ];
    }

    protected function hasFilters(): bool
    {
        foreach ($this->filterProperties() as $property) {
            if (filled($this->{$property})) {
                return true;
            }
        }

        return false;
    }

    public function render()
    {
        $level = $this->level();
        $scope = $this->scope();

        $query = CorporateAggregation::query($level, $scope, $this->filters());

        $budgetTotal = (float)$query->clone()->sum('budget_amount');
        $dataset = CorporateAggregation::ordered($query->clone(), $level)->paginate(25);

        return view('livewire.aggregation-corporate.level-index', [
            'level' => $level,
            'title' => CorporateAggregation::title($level),
            'columns' => CorporateAggregation::columns($level),
            'dataset' => $dataset,
            'budgetTotal' => $budgetTotal,
            'hasFilters' => $this->hasFilters(),
            'plans' => CorporateAggregation::plans(),
            'scope' => array_filter($scope, fn ($code) => filled($code)),
            'backUrl' => CorporateAggregation::backUrl($level, $scope),
            'drillLabel' => CorporateAggregation::drillLabel($level),
            'searchLabel' => CorporateAggregation::searchLabel($level),
            'searchExample' => CorporateAggregation::searchExample($level),
            'filterCounts' => $this->filterCounts(),
        ]);
    }

    /** How many values each box holds, so a pasted list can say "12 values". */
    protected function filterCounts(): array
    {
        return ['searchTerm' => \App\Support\ListFilter::count($this->searchTerm)];
    }

    /** Everything the filters match, not just the page on screen. */
    public function download()
    {
        ini_set('memory_limit', '-1');
        ini_set('max_execution_time', '0');

        $level = $this->level();

        return Excel::download(
            new AggregationCorporateExport($level, $this->scope(), $this->filters()),
            CorporateAggregation::fileName($level)
        );
    }
}
