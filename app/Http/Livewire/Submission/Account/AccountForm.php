<?php

namespace App\Http\Livewire\Submission\Account;

use App\Http\Livewire\Submission\Concerns\EditsSubmission;
use App\Models\Submission;
use Livewire\Component;

class AccountForm extends Component
{
    use EditsSubmission;

    public function mount(Submission $submission)
    {
        $this->initialiseSubmission($submission);
    }

    protected function codeColumn(): string
    {
        return 'account_code';
    }

    protected function kind(): string
    {
        return 'account';
    }

    protected function allowsBuCcEdit(): bool
    {
        return true;
    }

    protected function budgetIsCalculated(): bool
    {
        return true;
    }

    protected function itemRules(): array
    {
        return [
            'submission.account_code' => ['required', 'string', 'min:3', 'max:191'],
        ];
    }

    public function render()
    {
        return view('livewire.submission.account.account-form');
    }
}
