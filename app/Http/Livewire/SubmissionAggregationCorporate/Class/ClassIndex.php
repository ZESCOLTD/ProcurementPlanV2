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
    public $groupDescription;
    public $subGroupDescription;
    public $classDescription;

    public $codeGroup;
    public $codeSubGroup;

    protected $paginationTheme = 'bootstrap';

    protected $queryString = [
        'searchTerm' => ['except' => ''],
        'groupDescription' => ['except' => ''],
        'subGroupDescription' => ['except' => ''],
        'classDescription' => ['except' => ''],
    ];

    public function mount($codeGroup = null,$codeSubGroup = null)
    {
        $this->searchTerm = null;
        $this->groupDescription = null;
        $this->subGroupDescription = null;
        $this->classDescription = null;
        $this->codeGroup = $codeGroup ?? null;
        $this->codeSubGroup = $codeSubGroup ?? null;
    }

    public function updatingSearchTerm()
    {
        $this->resetPage();
    }

    public function updatingGroupDescription()
    {
        $this->resetPage();
    }

    public function updatingSubGroupDescription()
    {
        $this->resetPage();
    }

    public function updatingClassDescription()
    {
        $this->resetPage();
    }

    public function render()
    {
        $classDescription = $this->classDescription ?: $this->searchTerm;

        $query = SubmissionAggregationCorporateClass::query()
            ->when($this->codeGroup, function ($query) {
                return $query
                    ->where('code_group', trim($this->codeGroup));
            })
            ->when($this->codeSubGroup, function ($query) {
                return $query
                    ->where('code_subgroup', trim($this->codeSubGroup));
            })
            ->when($this->groupDescription, function ($query) {
                return $query
                    ->where(DB::raw("LOWER(code_group_description)"), "LIKE", "%" . strtolower(trim($this->groupDescription)) . "%");
            })
            ->when($this->subGroupDescription, function ($query) {
                return $query
                    ->where(DB::raw("LOWER(code_sub_group_description)"), "LIKE", "%" . strtolower(trim($this->subGroupDescription)) . "%");
            })
            ->when($classDescription, function ($query) use ($classDescription) {
                return $query
                    ->where(DB::raw("LOWER(code_class_description)"), "LIKE", "%" . strtolower(trim($classDescription)) . "%");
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
