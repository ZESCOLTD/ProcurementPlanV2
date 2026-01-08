<?php

namespace App\Http\Livewire\AggregationCorporate\SubGroup;

use App\Exports\AggregationCorporateSubGroupExport;
use App\Models\AggregationCorporateGroup;
use App\Models\AggregationCorporateSubGroup;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class SubGroupIndex extends Component
{
    use WithPagination;

    public $searchTerm;

    public $codeGroup;

    protected $paginationTheme = 'bootstrap';

    protected $queryString = [
        'searchTerm' => ['except' => '']
    ];

    public function mount($codeGroup = null)
    {
        $this->searchTerm = null;
        $this->codeGroup = $codeGroup ?? null;
    }

    public function updatingSearchTerm()
    {
        $this->resetPage();
    }

    public function render()
    {
        $dataset = AggregationCorporateSubGroup::query()
//            ->where('annual_tag', session()->get('current_budget'))
//            ->where('version', session()->get('version'))
            ->when($this->codeGroup, function ($query) {
                return $query
                    ->where('code_group', trim($this->codeGroup));
            })
            ->when($this->searchTerm, function ($query) {
                return $query
                    ->where(DB::raw("LOWER(code_sub_group_description)"), "LIKE", "%" . strtolower(trim($this->searchTerm)) . "%");
            })
            ->orderBy('code_group')
            ->orderBy('code_subgroup')
            ->paginate();

        return view('livewire.aggregation-corporate.sub-group.sub-group-index',compact('dataset'));
    }

    public function download()
    {
        $now = now()->format('M-Y');

        ini_set('memory_limit', '-1');
        return (new AggregationCorporateSubGroupExport($this->searchTerm, $this->codeGroup))->download("AggregationCorporateSubGroup-{$now}.xlsx");
    }
}
