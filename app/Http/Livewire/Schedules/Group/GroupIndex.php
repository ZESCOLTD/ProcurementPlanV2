<?php

namespace App\Http\Livewire\Schedules\Group;

use App\Exports\ScheduleGroupExport;
use App\Models\ScheduleArticle;
use App\Models\ScheduleClass;
use App\Models\ScheduleGroup;
use App\Models\ScheduleSubGroup;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class GroupIndex extends Component
{
    use WithPagination;

    public $searchTerm;
    public $searchTermRefined;

    protected $paginationTheme = 'bootstrap';

    protected $queryString = [
        'searchTerm' => ['except' => '']
    ];

    public function mount()
    {
        $this->searchTerm = null;
    }

    public function updatingSearchTerm()
    {
        $this->resetPage();
    }

    public function render()
    {
        $datasetCount = ScheduleGroup::query()
//            ->where('annual_tag', session()->get('current_budget'))
//            ->where('version', session()->get('version'))
        ;

        $datasetCountGroup = ScheduleGroup::query()
//            ->where('annual_tag', session()->get('current_budget'))
//            ->where('version', session()->get('version'))
            ->whereNotNull('advertising')
            ->sum('budget_amount');

        $datasetCountSubGroup = ScheduleSubGroup::query()
//            ->where('annual_tag', session()->get('current_budget'))
//            ->where('version', session()->get('version'))
            ->whereNotNull('advertising')
            ->sum('budget_amount');

        $datasetCountClass = ScheduleClass::query()
//            ->where('annual_tag', session()->get('current_budget'))
//            ->where('version', session()->get('version'))
            ->whereNotNull('advertising')
            ->sum('budget_amount');

        $datasetCountArticle = ScheduleArticle::query()
//            ->where('annual_tag', session()->get('current_budget'))
//            ->where('version', session()->get('version'))
            ->whereNotNull('advertising')
            ->sum('budget_amount');


        $dataset = ScheduleGroup::query()
//            ->where('annual_tag', session()->get('current_budget'))
//            ->where('version', session()->get('version'))
            ->when($this->searchTermRefined, function ($query) {
                return $query
                    ->whereNull('updated_by_name');
            })
            ->when($this->searchTerm, function ($query) {
                return $query
                    ->where(DB::raw("LOWER(code_group_description)"), "LIKE", "%" . strtolower(trim($this->searchTerm)) . "%");
            })
            ->paginate();

        return view('livewire.schedules.group.group-index', compact('dataset', 'datasetCount',
            'datasetCountGroup',
            'datasetCountSubGroup',
            'datasetCountClass',
            'datasetCountArticle'
        ));
    }


    public function download()
    {
        $now = now()->format('M-Y');

        ini_set('memory_limit', '-1');
        return (new ScheduleGroupExport($this->searchTerm))->download("ProcurementPlanGroup-Schedules-{$now}.xlsx");
    }
}
