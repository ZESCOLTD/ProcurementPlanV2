<?php

namespace App\Http\Livewire\Aggregation\Concerns;

use App\Support\ActiveScope;
use App\Support\Aggregation;
use App\Support\AggregationExporter;
use App\Support\ListFilter;
use Livewire\Attributes\Url;

/**
 * What the aggregation pages (corporate, business unit / cost unit and directorate) share. The
 * component names its family() and level() and uses WithPagination itself; the table and the Excel
 * download are both built by Aggregation, so they always agree.
 */
trait ListsAggregation
{
    /** One value or several (see ListFilter), matched against the level's code and description. */
    #[Url(except: '')]
    public string $searchTerm = '';

    /**
     * One plan, "year|version". It starts on the plan picked on the Budget year page; empty means
     * all plans. An empty value stays in the address so "All plans" survives a reload.
     */
    #[Url(as: 'plan')]
    public string $plan = '';

    #[Url(as: 'bu', except: '')]
    public string $searchTermBusinessUnit = '';

    #[Url(as: 'cc', except: '')]
    public string $searchTermCostUnit = '';

    /** Directorate views. Empty shows every directorate. */
    #[Url(as: 'directorate', except: '')]
    public string $searchTermDirectorate = '';

    /** One of Aggregation::sortOptions(), e.g. "budget_amount:desc". Empty keeps the default order. */
    #[Url(as: 'sort', except: '')]
    public string $sort = '';

    public ?string $codeGroup = null;

    public ?string $codeSubGroup = null;

    public ?string $codeClass = null;

    public ?string $codeArticle = null;

    protected $paginationTheme = 'bootstrap';

    /** corporate, bucc or directorate */
    abstract protected function family(): string;

    abstract protected function level(): string;

    public function mount($codeGroup = null, $codeSubGroup = null, $codeClass = null, $codeArticle = null): void
    {
        $this->codeGroup = $codeGroup;
        $this->codeSubGroup = $codeSubGroup;
        $this->codeClass = $codeClass;
        $this->codeArticle = $codeArticle;

        // A plan in the address (even an empty one, "All plans") wins; otherwise start on the selected plan.
        if (!request()->query->has('plan')) {
            $this->plan = Aggregation::currentPlan();
        }
    }

    public function updatingSearchTerm(): void
    {
        $this->resetPage();
    }

    public function updatingPlan(): void
    {
        $this->resetPage();
    }

    public function updatingSearchTermBusinessUnit(): void
    {
        $this->resetPage();
    }

    public function updatingSearchTermCostUnit(): void
    {
        $this->resetPage();
    }

    public function updatingSearchTermDirectorate(): void
    {
        $this->resetPage();
    }

    public function updatingSort(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(array_values(array_diff($this->filterProperties(), ['plan'])));
        $this->plan = Aggregation::currentPlan();
        $this->resetPage();
    }

    protected function aggregation(): Aggregation
    {
        // Every link the page builds (drill down, back, tabs) stays on the plan chosen here.
        return Aggregation::make($this->family(), $this->level())->withPlan($this->plan);
    }

    /** Properties that hold a filter box on this page (the sort is not a filter). */
    protected function filterProperties(): array
    {
        $aggregation = $this->aggregation();
        $properties = ['searchTerm'];

        if ($aggregation->hasPlanFilter()) {
            $properties[] = 'plan';
        }

        if ($aggregation->hasUnitFilters()) {
            array_push($properties, 'searchTermBusinessUnit', 'searchTermCostUnit');
        }

        if ($aggregation->hasDirectorateFilter()) {
            $properties[] = 'searchTermDirectorate';
        }

        return $properties;
    }

    /** The filter boxes and the sort, as Aggregation::query() and ordered() take them. */
    protected function filters(): array
    {
        $aggregation = $this->aggregation();

        $filters = ['search' => $this->searchTerm, 'sort' => $this->sort, 'scopeDirectorate' => ActiveScope::directorate()];

        if ($aggregation->hasPlanFilter()) {
            $filters['plan'] = $this->plan;
        }

        if ($aggregation->hasUnitFilters()) {
            $filters['businessUnit'] = $this->searchTermBusinessUnit;
            $filters['costUnit'] = $this->searchTermCostUnit;
        }

        if ($aggregation->hasDirectorateFilter()) {
            $filters['directorate'] = $this->searchTermDirectorate;
        }

        return $filters;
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

    /** True when the filter boxes (or a plan other than the selected one) narrow the list. */
    protected function hasFilters(): bool
    {
        foreach ($this->filterProperties() as $property) {
            if ($property === 'plan') {
                continue; // the plan has its own "back to the selected plan" link
            }

            if (filled($this->{$property})) {
                return true;
            }
        }

        return false;
    }

    public function render()
    {
        $aggregation = $this->aggregation();
        $scope = $this->scope();
        $filters = $this->filters();

        $query = $aggregation->query($scope, $filters);

        $budgetTotal = (float)$query->clone()->sum('budget_amount');
        $dataset = $aggregation->ordered($query->clone(), $this->sort)->paginate(25);

        return view('livewire.aggregation.level-index', [
            'aggregation' => $aggregation,
            'level' => $this->level(),
            'heading' => $aggregation->heading(),
            'title' => $aggregation->title(),
            'columns' => $aggregation->columns(),
            'dataset' => $dataset,
            'budgetTotal' => $budgetTotal,
            'hasFilters' => $this->hasFilters(),
            'plans' => $aggregation->plans(),
            'planLabel' => Aggregation::planLabel($this->plan),
            'currentPlan' => Aggregation::currentPlan(),
            'sections' => $aggregation->sections(),
            'directorates' => $aggregation->directorates($filters),
            'scopeDirectorate' => ActiveScope::directorate(),
            'sortOptions' => $aggregation->sortOptions(),
            'scope' => array_filter($scope, fn ($code) => filled($code)),
            'backUrl' => $aggregation->backUrl($scope),
            'drillLabel' => $aggregation->drillLabel(),
            'searchLabel' => $aggregation->searchLabel(),
            'searchExample' => $aggregation->searchExample(),
            'filterCounts' => $this->filterCounts(),
        ]);
    }

    /** Back to the plan picked on the Budget year page. */
    public function useSelectedPlan(): void
    {
        $this->plan = Aggregation::currentPlan();
        $this->resetPage();
    }

    /** How many values each box holds, so a pasted list can say "12 values". */
    protected function filterCounts(): array
    {
        return [
            'searchTerm' => ListFilter::count($this->searchTerm),
            'searchTermBusinessUnit' => ListFilter::count($this->searchTermBusinessUnit),
            'searchTermCostUnit' => ListFilter::count($this->searchTermCostUnit),
        ];
    }

    /** Everything the filters match, not just the page on screen (built and streamed at the download address). */
    public function download()
    {
        $token = AggregationExporter::stash($this->family(), $this->level(), $this->scope(), $this->filters());

        return $this->redirect(route('submission.export.download', $token, false));
    }
}
