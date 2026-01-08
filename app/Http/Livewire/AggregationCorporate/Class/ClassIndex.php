<?php

namespace App\Http\Livewire\AggregationCorporate\Class;

use App\Exports\AggregationCorporateClassExport;
use App\Models\AggregationCorporateClass;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class ClassIndex extends Component
{
    use WithPagination;

    public $searchTerm;

    public $codeGroup;
    public $codeSubGroup;

    protected $paginationTheme = 'bootstrap';

    protected $queryString = [
        'searchTerm' => ['except' => '']
    ];

    public function mount($codeGroup = null,$codeSubGroup = null)
    {
        $this->searchTerm = null;
        $this->codeGroup = $codeGroup ?? null;
        $this->codeSubGroup = $codeSubGroup ?? null;
    }

    public function updatingSearchTerm()
    {
        $this->resetPage();
    }


    public function render()
    {
        $dataset = AggregationCorporateClass::query()
//            ->where('annual_tag', session()->get('current_budget'))
//            ->where('version', session()->get('version'))
            ->when($this->codeGroup, function ($query) {
                return $query
                    ->where('code_group', trim($this->codeGroup));
            })
            ->when($this->codeSubGroup, function ($query) {
                return $query
                    ->where('code_subgroup', trim($this->codeSubGroup));
            })
            ->when($this->searchTerm, function ($query) {
                return $query
                    ->where(DB::raw("LOWER(code_class_description)"), "LIKE", "%" . strtolower(trim($this->searchTerm)) . "%");
            })
            ->orderBy('code_group')
            ->orderBy('code_subgroup')
            ->orderBy('code_class')
            ->paginate();

        return view('livewire.aggregation-corporate.class.class-index',compact('dataset'));
    }

    public function download(){
        $now = now()->format('M-Y');

        ini_set('memory_limit', '-1');
        return (new AggregationCorporateClassExport($this->searchTerm,$this->codeGroup,$this->codeSubGroup))->download("AggregationCorporateClass-{$now}.xlsx");
    }
}
