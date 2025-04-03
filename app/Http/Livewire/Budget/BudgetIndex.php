<?php

namespace App\Http\Livewire\Budget;

use App\Models\Budget;
use Livewire\Component;

class BudgetIndex extends Component
{
    public function render()
    {
        return view('livewire.budget.budget-index');
    }

    public function assign(Budget $budget){
        session()->forget('current_budget');
        session(['current_budget' => $budget->year]);
        $this->redirect(route('procurementPlan.index'));
    }
}
