<?php

namespace App\Http\Livewire\Budget;

use App\Models\Budget;
use App\Support\Access;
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
        $this->authorizeManage();

        $this->budget = $budget ?? new Budget();
    }

    /** Livewire actions skip the route middleware, so the permission is checked here too. */
    private function authorizeManage(): void
    {
        abort_unless(Access::allows(auth()->user(), 'budgets.manage'), 403);
    }

    public function render()
    {
        return view('livewire.budget.budget-form');
    }

    public function submit()
    {
        $this->authorizeManage();

        $this->validate();

        $this->budget->save();

        session()->flash('message', 'Budget saved successfully.');

        return redirect()->route('budget.index');
    }
}
