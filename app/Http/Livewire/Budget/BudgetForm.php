<?php

namespace App\Http\Livewire\Budget;

use App\Models\Budget;
use App\Models\Submission;
use App\Support\Access;
use App\Support\BudgetStamp;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

/**
 * Add or edit a budget year (plan) and its version. Year and version are what every submission is
 * stamped with, so once a plan has submissions they are locked and the plan can no longer be deleted.
 */
class BudgetForm extends Component
{
    #[Locked]
    public ?int $budgetId = null;

    public string $name = '';

    public string $year = '';

    public string $version = '1';

    public function mount(Budget $budget): void
    {
        $this->authorizeManage();

        if ($budget->exists) {
            $this->budgetId = (int)$budget->getKey();
            $this->name = (string)$budget->name;
            $this->year = (string)$budget->year;
            $this->version = (string)$budget->version;

            return;
        }

        // A sensible starting point: next year's plan, first version.
        $this->year = (string)(now()->year + 1);
        $this->name = $this->year . ' Procurement Plan';
    }

    /** Livewire actions skip the route middleware, so the permission is checked here too. */
    private function authorizeManage(): void
    {
        abort_unless(Access::allows(auth()->user(), 'budgets.manage'), 403);
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'year' => ['required', 'integer', 'between:2000,2100'],
            'version' => [
                'required', 'integer', 'between:1,99',
                Rule::unique('budgets', 'version')
                    ->where(fn ($query) => $query->where('year', (int)$this->year)->whereNull('deleted_at'))
                    ->ignore($this->budgetId),
            ],
        ];
    }

    protected function messages(): array
    {
        return [
            'name.required' => 'Give the plan a name, for example "2027 Procurement Plan".',
            'year.required' => 'Enter the budget year.',
            'year.integer' => 'The year must be a number, for example 2027.',
            'year.between' => 'The year must be between 2000 and 2100.',
            'version.required' => 'Enter the plan version.',
            'version.integer' => 'The version must be a whole number, for example 1.',
            'version.between' => 'The version must be between 1 and 99.',
            'version.unique' => 'The ' . $this->year . ' plan already has a version ' . $this->version . '. Choose another version.',
        ];
    }

    public function updated($property): void
    {
        if (in_array($property, ['year', 'version'], true)) {
            $this->resetValidation(['year', 'version']);
        }
    }

    /** Items already submitted into this plan (0 for a new one). */
    private function submissionCount(): int
    {
        if (! $this->budgetId) {
            return 0;
        }

        $budget = Budget::query()->find($this->budgetId);

        if (! $budget) {
            return 0;
        }

        try {
            return (int)Submission::query()
                ->whereRaw(BudgetStamp::yearExpression() . ' = ?', [trim((string)$budget->year)])
                ->whereRaw(BudgetStamp::versionExpression() . ' = ?', [trim((string)$budget->version)])
                ->count();
        } catch (Throwable) {
            return 0;
        }
    }

    public function submit()
    {
        $this->authorizeManage();

        $this->name = trim($this->name);
        $this->year = trim($this->year);
        $this->version = trim($this->version);

        $this->validate();

        $budget = $this->budgetId ? Budget::query()->findOrFail($this->budgetId) : new Budget();

        $budget->name = $this->name;

        // The year and version cannot change under existing submissions; the name always can.
        if (! $budget->exists || $this->submissionCount() === 0) {
            $budget->year = (int)$this->year;
            $budget->version = (int)$this->version;
        }

        $budget->save();

        session()->flash('message', 'The ' . $budget->year . ' plan, version ' . $budget->version . ', was saved.');

        return redirect()->route('budget.index');
    }

    public function delete()
    {
        $this->authorizeManage();

        $budget = $this->budgetId ? Budget::query()->find($this->budgetId) : null;

        abort_if(! $budget, 404);

        if ($this->submissionCount() > 0) {
            $this->addError('delete', 'This plan has submissions, so it cannot be deleted.');

            return null;
        }

        $label = 'The ' . $budget->year . ' plan, version ' . $budget->version . ', was deleted.';

        // Do not leave a deleted plan selected in somebody's session.
        if ((string)session('current_budget') === (string)$budget->year && (string)session('version') === (string)$budget->version) {
            session()->forget(['current_budget', 'version']);
        }

        $budget->delete();

        session()->flash('message', $label);

        return redirect()->route('budget.index');
    }

    public function render()
    {
        $used = $this->submissionCount();

        return view('livewire.budget.budget-form', [
            'editing' => $this->budgetId !== null,
            'used' => $used,
            'locked' => $used > 0,
        ]);
    }
}
