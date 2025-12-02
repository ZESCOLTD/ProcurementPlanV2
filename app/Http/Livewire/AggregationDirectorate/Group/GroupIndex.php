<?php

namespace App\Http\Livewire\AggregationDirectorate\Group;

use App\Exports\AggregationDirectorateGroupExport;
use App\Models\AggregationDirectorateGroup;
use App\Models\BudgetSystem\Directorate;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;
use function Laravel\Prompts\select;

class GroupIndex extends Component
{
    use WithPagination;

    public $searchTerm;
    public $directorates = [];
    public $searchTermDirectorate;

    protected $paginationTheme = 'bootstrap';

    protected $queryString = [
        'searchTerm' => ['except' => '']
    ];

    public function mount()
    {
        $this->searchTerm = null;
        $this->searchTermDirectorate = null;
    }

    public function updatingSearchTerm()
    {
        $this->resetPage();
    }

    public function render()
    {
        $this->directorates = Directorate::query()
            ->select('name')
            ->groupBy('name')
            ->get();

        $dataset = AggregationDirectorateGroup::query()
            ->where('annual_tag', session()->get('current_budget'))
            ->where('version', session()->get('version'))
            ->when($this->searchTerm, function ($query) {
                return $query
                    ->where(DB::raw("LOWER(code_group_description)"), "LIKE", "%" . strtolower(trim($this->searchTerm)) . "%");
            })
            ->when($this->searchTermDirectorate, function ($query) {
                return $query
                    ->where(DB::raw("LOWER(directorate)"), "LIKE", "%" . strtolower(trim($this->searchTermDirectorate)) . "%");
            })
            ->paginate();

        return view('livewire.aggregation-directorate.group.group-index', compact('dataset'));
    }

    public function download()
    {
        $now = now()->format('M-Y');

        ini_set('memory_limit', '-1');
        return (new AggregationDirectorateGroupExport($this->searchTerm,$this->searchTermDirectorate))->download("AggregationDirectorateGroup-{$now}.xlsx");
    }
}
