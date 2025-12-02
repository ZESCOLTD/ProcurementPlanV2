<?php

namespace App\Http\Livewire\Budget;

use App\Models\Budget;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Livewire\Component;
use Livewire\WithPagination;

class BudgetIndex extends Component
{
    use WithPagination;

    public $searchTerm;

    protected $paginationTheme = 'bootstrap';

    protected $queryString = [
        'searchTerm' => ['except' => '']
    ];

    public function updatingSearchTerm()
    {
        $this->resetPage();
    }

    public function mount(){
        $this->searchTerm = null;
    }

    public function render()
    {
        $dataset = Budget::query()
            ->when($this->searchTerm, function ($query) {
                return $query
                    ->where(DB::raw("LOWER(year)"), "LIKE", "%" . strtolower(trim($this->searchTerm)) . "%")
                    ;
            })
            ->paginate();

        return view('livewire.budget.budget-index',compact('dataset'));
    }

    public function assign(Budget $budget)
    {
        // Clear previous budget session data
//        session()->forget(['current_budget', 'version']);

        // Store new budget details
//        session()->put([
//            'current_budget' => $budget->year,
//            'version' => $budget->version,
//        ]);


        dd($budget);

        session()->put([
            'current_budget' => 2026,
            'version' => 2,
        ]);

        // Redirect properly
        return Redirect::route('corporate.group.index')
            ->with('message', 'Saved successfully');
    }
}
