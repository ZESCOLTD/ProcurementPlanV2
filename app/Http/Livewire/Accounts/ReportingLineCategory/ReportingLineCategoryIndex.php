<?php

namespace App\Http\Livewire\Accounts\ReportingLineCategory;

use App\Models\ReportLineCategoryView;
use App\Models\ReportLineView;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class ReportingLineCategoryIndex extends Component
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
        $dataset = ReportLineCategoryView::query()
            ->where('annual_tag', session()->get('current_budget'))
            ->when($this->searchTerm, function ($query) {
                return $query
                    ->where(DB::raw("LOWER(reporting_line_category)"), "LIKE", "%" . strtolower(trim($this->searchTerm)) . "%")
                    ;
            })
            ->paginate();

        return view('livewire.accounts.reporting-line-category.reporting-line-category-index',compact('dataset'));
    }
}
