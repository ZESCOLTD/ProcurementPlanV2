<?php

namespace App\Http\Livewire\Accounts\ReportingLine;

use App\Models\ReportLineCategoryView;
use App\Models\ReportLineView;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class ReportingLineIndex extends Component
{
    use WithPagination;

    public $searchTerm;

    public $reportingLineCategoryId;

    protected $paginationTheme = 'bootstrap';

    protected $queryString = [
        'searchTerm' => ['except' => '']
    ];

    public function mount($reportingLineCategoryId = null)
    {
        $this->searchTerm = null;
        $this->reportingLineCategoryId = $reportingLineCategoryId ?? null;
    }

    public function updatingSearchTerm()
    {
        $this->resetPage();
    }

    public function render()
    {
        $dataset = ReportLineView::query()
            ->where('annual_tag', session()->get('current_budget'))
            ->when($this->reportingLineCategoryId, function ($query) {
                return $query
                    ->where(DB::raw("LOWER(reporting_line_category_id)"), "LIKE", "%" . strtolower(trim($this->reportingLineCategoryId)) . "%")
                    ;
            })
            ->when($this->searchTerm, function ($query) {
                return $query
                    ->where(DB::raw("LOWER(reporting_line)"), "LIKE", "%" . strtolower(trim($this->searchTerm)) . "%")
                    ;
            })
            ->paginate();

        return view('livewire.accounts.reporting-line.reporting-line-index',compact('dataset'));
    }
}
