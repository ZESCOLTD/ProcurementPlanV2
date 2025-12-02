<?php

namespace App\Http\Livewire\Budget;

use App\Models\Budget;
use Livewire\Component;

class BudgetForm extends Component
{
    public Budget $budget;

    public function rules()
    {
        return[
            'budget.name' => 'required|string|max:255',
            'budget.year' => 'required|integer',
            'budget.version' => 'required|integer',
        ];
    }

    public function mount(Budget $budget)
    {
        $this->budget = $budget ?? new Budget();
    }
    public function render()
    {
        return view('livewire.budget.budget-form');
    }

    public function submit()
    {
        $this->validate();

        $this->budget->save();

        session()->flash('message', 'Budget saved successfully.');

        return redirect()->route('budget.budget-index');
    }
}
