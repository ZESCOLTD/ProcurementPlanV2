<?php

namespace App\Http\Livewire\AggregationDirectorate\Group;

use App\Exports\AggregationDirectorateGroupExport;
use App\Models\AggregationDirectorateGroup;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class GroupIndex extends Component
{
    use WithPagination;

    public $searchTerm;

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
        $dataset = AggregationDirectorateGroup::query()
            ->where('annual_tag', session()->get('current_budget'))
            ->when($this->searchTerm, function ($query) {
                return $query
                    ->where(DB::raw("LOWER(code_group_description)"), "LIKE", "%" . strtolower(trim($this->searchTerm)) . "%")
                    ;
            })
            ->paginate();

        return view('livewire.aggregation-directorate.group.group-index',compact('dataset'));
    }

    public function download()
    {
        $now = now()->format('M-Y');

        ini_set('memory_limit', '-1');
        return (new AggregationDirectorateGroupExport($this->searchTerm))->download("AggregationDirectorateGroup-{$now}.xlsx");
    }
}
