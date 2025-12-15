<?php

namespace App\Http\Livewire\Schedules\Class;

use App\Exports\ScheduleClassExport;
use App\Models\AggregationCorporateClass;
use App\Models\ScheduleClass;
use App\Models\ScheduleGroup;
use App\Models\ScheduleSubGroup;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class ClassIndex extends Component
{

    use WithPagination;

    public $searchTerm;
    public $searchTermGroup;
    public $searchTermSubGroup;
    public $searchTermRefined;

    public $codeGroup;
    public $codeSubGroup;

    public $groups;
    public $subgroups;

    protected $paginationTheme = 'bootstrap';

    protected $queryString = [
        'searchTerm' => ['except' => '']
    ];

    public function mount($codeGroup = null, $codeSubGroup = null)
    {
        $this->searchTerm = null;
        $this->searchTermGroup = null;
        $this->searchTermSubGroup = null;
        $this->searchTermRefined = null;

        $this->codeGroup = $codeGroup ?? null;
        $this->codeSubGroup = $codeSubGroup ?? null;
    }

    public function updatingSearchTerm()
    {
        $this->resetPage();
    }

    public function render()
    {
        $this->groups = ScheduleGroup::select(['code_group', 'code_group_description'])
//            ->where('annual_tag', session()->get('current_budget'))
//            ->where('version', session()->get('version'))
            ->orderBy('code_group')
            ->get();

        $this->subgroups = ScheduleSubGroup::select(['code_subgroup', 'code_sub_group_description'])
//            ->where('annual_tag', session()->get('current_budget'))
//            ->where('version', session()->get('version'))
            ->when($this->searchTermGroup, function ($query) {
                return $query
                    ->where('code_group', $this->searchTermGroup);
            })
            ->orderBy('code_subgroup')
            ->groupBy(['code_subgroup', 'code_sub_group_description'])
            ->get();


        $dataset = ScheduleClass::query()
            ->when($this->searchTermRefined, function ($query) {
                return $query
                    ->whereNull('updated_by_name');
            })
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
            ->when($this->searchTerm, function ($query) {
                return $query
                    ->where(DB::raw("LOWER(code_class_description)"), "LIKE", "%" . strtolower(trim($this->searchTerm)) . "%");
            })
            ->paginate();

        return view('livewire.schedules.class.class-index', compact('dataset'));
    }

    public function download(){
        $now = now()->format('M-Y');

        ini_set('memory_limit', '-1');
        return (new ScheduleClassExport($this->searchTerm,$this->codeGroup,$this->codeSubGroup))->download("ProcurementPlanClass-Schedules-{$now}.xlsx");
    }
}
