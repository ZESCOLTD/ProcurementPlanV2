<?php

namespace App\Http\Livewire\SubmissionAggregationCorporate\Class;

use App\Models\SubmissionAggregationCorporateClass;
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
        $query = SubmissionAggregationCorporateClass::query()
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
            });

        $summary = [
            'classes' => (clone $query)->count(DB::raw('DISTINCT code_class')),
            'groups' => (clone $query)->count(DB::raw('DISTINCT code_group')),
            'subgroups' => (clone $query)->count(DB::raw('DISTINCT code_subgroup')),
            'quantity' => (clone $query)->sum('quantity'),
            'budget' => (clone $query)->sum('budget_amount'),
            'annual_tags' => (clone $query)->count(DB::raw('DISTINCT annual_tag')),
        ];

        $dataset = (clone $query)
            ->orderBy('code_group')
            ->orderBy('code_subgroup')
            ->orderBy('code_class')
            ->paginate();

        return view('livewire.submission-aggregation-corporate.class.class-index', compact('dataset', 'summary'));
    }
}
