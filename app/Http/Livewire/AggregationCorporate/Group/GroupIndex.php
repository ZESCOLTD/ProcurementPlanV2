<?php

namespace App\Http\Livewire\AggregationCorporate\Group;

use App\Exports\AggregationCorporateGroupExport;
use App\Models\AggregationCorporateGroup;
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
        $dataset = AggregationCorporateGroup::query()
//            ->where('annual_tag', session()->get('current_budget'))
//            ->where('version', session()->get('version'))
            ->when($this->searchTerm, function ($query) {
                return $query
                    ->where(DB::raw("LOWER(code_group_description)"), "LIKE", "%" . strtolower(trim($this->searchTerm)) . "%");
            })
            ->orderBy('code_group')
            ->paginate();

        return view('livewire.aggregation-corporate.group.group-index', compact('dataset'));
    }

    public function download()
    {
        $now = now()->format('M-Y');

        ini_set('memory_limit', '-1');
        return (new AggregationCorporateGroupExport($this->searchTerm))->download("AggregationCorporateGroup-{$now}.xlsx");
    }
}
