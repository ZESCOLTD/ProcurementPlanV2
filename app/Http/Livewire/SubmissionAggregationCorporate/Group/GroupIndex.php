<?php

namespace App\Http\Livewire\SubmissionAggregationCorporate\Group;

use App\Models\SubmissionAggregationCorporateGroup;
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
        $dataset = SubmissionAggregationCorporateGroup::query()
//            ->where('annual_tag', session()->get('current_budget'))
//            ->where('version', session()->get('version'))
            ->when($this->searchTerm, function ($query) {
                return $query
                    ->where(DB::raw("LOWER(code_group_description)"), "LIKE", "%" . strtolower(trim($this->searchTerm)) . "%");
            })
            ->paginate();

        return view('livewire.submission-aggregation-corporate.group.group-index', compact('dataset'));
    }
}
