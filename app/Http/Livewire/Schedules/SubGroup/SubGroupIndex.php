<?php

namespace App\Http\Livewire\Schedules\SubGroup;

use App\Exports\ScheduleSubGroupExport;
use App\Models\AggregationCorporateSubGroup;
use App\Models\ScheduleSubGroup;
use App\Models\SubmissionAggregationCorporateSubGroup;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class SubGroupIndex extends Component
{
    use WithPagination;

    public $searchTerm;
    public $searchTermGroup;
    public $searchTermRefined;

    public $codeGroup;

    protected $paginationTheme = 'bootstrap';

    protected $queryString = [
        'searchTerm' => ['except' => '']
    ];

    public function mount($codeGroup = null)
    {
        $this->searchTerm = null;
        $this->searchTermGroup = null;
        $this->codeGroup = $codeGroup ?? null;
    }

    public function updatingSearchTerm()
    {
        $this->resetPage();
    }

    public function render()
    {
        $groups = SubmissionAggregationCorporateSubGroup::select(['code_group', 'code_group_description'])
//            ->where('annual_tag', session()->get('current_budget'))
//            ->where('version', session()->get('version'))
            ->orderBy('code_group')
            ->get();


        $dataset = ScheduleSubGroup::query()
//            ->where('annual_tag', session()->get('current_budget'))
//            ->where('version', session()->get('version'))
            ->when($this->searchTermRefined, function ($query) {
                return $query
                    ->whereNull('updated_by_name');
            })
            ->when($this->codeGroup, function ($query) {
                return $query
                    ->where('code_group', trim($this->codeGroup));
            })
            ->when($this->searchTermGroup, function ($query) {
                return $query
                    ->where('code_group', trim($this->searchTermGroup));
            })
            ->when($this->searchTerm, function ($query) {
                return $query
                    ->where(DB::raw("LOWER(code_sub_group_description)"), "LIKE", "%" . strtolower(trim($this->searchTerm)) . "%");
            })
            ->orderBy('code_subgroup')
            ->paginate();

        return view('livewire.schedules.sub-group.sub-group-index', compact('dataset', 'groups'));
    }

    public function download()
    {
        $now = now()->format('M-Y');

        ini_set('memory_limit', '-1');
        return (new ScheduleSubGroupExport($this->searchTerm, $this->codeGroup))->download("ProcurementPlanSubGroup-Schedules-{$now}.xlsx");
    }
}
