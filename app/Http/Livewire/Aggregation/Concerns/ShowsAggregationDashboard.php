<?php

namespace App\Http\Livewire\Aggregation\Concerns;

use App\Support\ActiveScope;
use App\Support\Aggregation;
use App\Support\AggregationDashboard;
use Livewire\Attributes\Url;

/**
 * The overview page of an aggregation (corporate, directorate or business unit / cost unit): what
 * was planned for one plan, split by directorate, business unit and group, with a way into each
 * section. The component names its family(); the figures come from AggregationDashboard.
 */
trait ShowsAggregationDashboard
{
    /** "year|version"; starts on the plan picked on the Budget year page, empty means all plans. */
    #[Url(as: 'plan')]
    public string $plan = '';

    /** corporate, bucc or directorate */
    abstract protected function family(): string;

    public function mount(): void
    {
        if (!request()->query->has('plan')) {
            $this->plan = Aggregation::currentPlan();
        }
    }

    public function useSelectedPlan(): void
    {
        $this->plan = Aggregation::currentPlan();
    }

    public function render()
    {
        $family = $this->family();
        $aggregation = Aggregation::make($family, 'group')->withPlan($this->plan);
        $dashboard = new AggregationDashboard($this->plan, ActiveScope::directorate());

        $breakdowns = [];

        if ($family !== 'bucc') {
            $breakdowns['directorate'] = ['title' => 'By directorate', 'noun' => 'directorates', 'data' => $dashboard->breakdown('directorate', $family === 'directorate' ? 15 : 8)];
        }

        if ($family !== 'directorate') {
            $breakdowns['unit'] = ['title' => 'By business unit', 'noun' => 'business units', 'data' => $dashboard->breakdown('unit', $family === 'bucc' ? 15 : 8)];
        }

        $breakdowns['group'] = ['title' => 'By group', 'noun' => 'groups', 'data' => $dashboard->breakdown('group', 10)];

        $sections = array_map(function (array $section) {
            $section['active'] = $section['key'] === 'dashboard';

            return $section;
        }, $aggregation->sections());

        return view('livewire.aggregation.dashboard', [
            'family' => $family,
            'aggregation' => $aggregation,
            'heading' => $aggregation->heading(),
            'summary' => $dashboard->summary(),
            'breakdowns' => $breakdowns,
            'plans' => $aggregation->plans(),
            'planLabel' => Aggregation::planLabel($this->plan),
            'currentPlan' => Aggregation::currentPlan(),
            'scopeDirectorate' => ActiveScope::directorate(),
            'sections' => $sections,
        ]);
    }
}
