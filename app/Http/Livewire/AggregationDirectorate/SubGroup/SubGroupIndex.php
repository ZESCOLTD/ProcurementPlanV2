<?php

namespace App\Http\Livewire\AggregationDirectorate\SubGroup;

use App\Exports\AggregationCorporateSubGroupExport;
use App\Exports\AggregationDirectorateSubGroupExport;
use App\Models\AggregationDirectorateSubGroup;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class SubGroupIndex extends Component
{
    use WithPagination;

    public $searchTerm;
    public $directorates = [];
    public $searchTermDirectorate;

    public $codeGroup;

    protected $paginationTheme = 'bootstrap';

    protected $queryString = [
        'searchTerm' => ['except' => '']
    ];

    public function mount($codeGroup = null)
    {
        $this->searchTerm = null;
        $this->searchTermDirectorate = null;
        $this->codeGroup = $codeGroup ?? null;
    }

    public function updatingSearchTerm()
    {
        $this->resetPage();
    }

    public function render()
    {

        $this->directorates = AggregationDirectorateSubGroup::query()
            ->select('directorate')
            ->groupBy('directorate')
            ->get();

        $dataset = AggregationDirectorateSubGroup::query()
            ->where('annual_tag', session()->get('current_budget'))
            ->when($this->codeGroup, function ($query) {
                return $query
                    ->where('code_group', $this->codeGroup);
            })
            ->when($this->searchTerm, function ($query) {
                return $query
                    ->where(DB::raw("LOWER(code_sub_group_description)"), "LIKE", "%" . strtolower(trim($this->searchTerm)) . "%");
            })
            ->paginate();

        return view('livewire.aggregation-directorate.sub-group.sub-group-index',compact('dataset'));
    }

    public function download()
    {
        $now = now()->format('M-Y');

        ini_set('memory_limit', '-1');
        return (new AggregationDirectorateSubGroupExport($this->searchTerm, $this->codeGroup))->download("AggregationDirectorateSubGroup-{$now}.xlsx");
    }
}
