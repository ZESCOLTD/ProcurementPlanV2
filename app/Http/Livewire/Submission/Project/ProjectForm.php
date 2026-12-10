<?php

namespace App\Http\Livewire\Submission\Project;

use App\Http\Livewire\Submission\Concerns\EditsSubmission;
use App\Models\Submission;
use Livewire\Component;

class ProjectForm extends Component
{
    use EditsSubmission;

    public function mount(Submission $submission)
    {
        $this->initialiseSubmission($submission);
    }

    protected function codeColumn(): string
    {
        return 'project_code';
    }

    protected function kind(): string
    {
        return 'project';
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
            'submission.project_code' => ['required', 'string', 'min:2', 'max:191'],
        ];
    }

    public function render()
    {
        return view('livewire.submission.project.project-form');
    }
}
