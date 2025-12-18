<?php

namespace App\Http\Livewire\Submission\Account;

use App\Models\BudgetSystem\ArticleCombined;
use App\Models\BudgetSystem\OrganogramMappingView;
use App\Models\FundSource;
use App\Models\Submission;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Livewire\Component;

class AccountForm extends Component
{
    public Submission $submission;
    public $fundsSources = [];

    public function rules()
    {
        return [
            'submission.annual_tag' => ['nullable'],
            'submission.version' => ['nullable'],
            'submission.procurement_description' => ['nullable', 'string', 'min:3', 'max:900'],
            'submission.account_code' => ['required', 'string', 'min:3', 'max:191'],
//            'submission.article_description' => ['required', 'string', 'min:3', 'max:191'],
//            'submission.code_group' => ['nullable', 'string', 'max:191'],
//            'submission.code_group_description' => ['nullable', 'string', 'min:3', 'max:191'],
//            'submission.code_subgroup' => ['nullable', 'string', 'max:191'],
//            'submission.code_sub_group_description' => ['nullable', 'string', 'min:3', 'max:191'],
//            'submission.code_class' => ['nullable', 'string', 'max:191'],
//            'submission.code_class_description' => ['nullable', 'string', 'min:3', 'max:191'],
//            'submission.price_map' => ['nullable',],
//            'submission.unit_of_measure' => ['nullable', 'string', 'min:3', 'max:191'],
            'submission.funding_source' => ['nullable', 'string', 'min:3', 'max:191'],
            'submission.currency' => ['nullable', 'string', 'min:3', 'max:191'],
            'submission.quantity' => ['required', 'integer',],
            'submission.unit_cost' => ['required', 'numeric'],
            'submission.budget_amount' => ['required', 'numeric'],
            'submission.tender_advertised_at' => ['required',],
            'submission.contract_execution_at' => ['required',],
            'submission.contract_duration' => ['nullable',],
            'submission.contract_completion_at' => ['required',],

            'submission.unit_name' => ['nullable',],
            'submission.bu_code' => ['required', 'numeric'],
            'submission.bu_name' => ['required',],
            'submission.cc_code' => ['required', 'numeric'],
            'submission.cc_name' => ['required',],
            'submission.directorate' => ['nullable',],
            'submission.directorateOrganoGram' => ['nullable',],
            'submission.functional_section' => ['nullable',],

            'submission.created_by_man_no' => ['nullable',],
            'submission.created_by_name' => ['nullable',],
            'submission.created_by_bu_code' => ['nullable',],
            'submission.created_by_bu_name' => ['nullable',],
            'submission.created_by_cc_code' => ['nullable',],
            'submission.created_by_cc_name' => ['nullable',],
            'submission.created_by_directorate' => ['nullable',],
            'submission.created_by_functional_section' => ['nullable',],

            'submission.updated_by_man_no' => ['nullable',],
            'submission.updated_by_name' => ['nullable',],
            'submission.updated_by_bu_code' => ['nullable',],
            'submission.updated_by_bu_name' => ['nullable',],
            'submission.updated_by_cc_code' => ['nullable',],
            'submission.updated_by_cc_name' => ['nullable',],
            'submission.updated_by_directorate' => ['nullable',],
            'submission.updated_by_functional_section' => ['nullable',],

        ];
    }

    public function mount(Submission $submission)
    {
        $this->submission = $submission ?? new Submission();

        if (!$this->submission->exists) {
            $this->submission->annual_tag = now()->format('Y');
            $this->submission->version = 1;

            $this->submission->created_by_man_no = Auth::user()->man_no ?? null;
            $this->submission->created_by_name = Auth::user()->name ?? null;
            $this->submission->created_by_bu_code = Auth::user()->bu_code ?? null;
            $this->submission->created_by_bu_name = Auth::user()->bu_name ?? null;
            $this->submission->created_by_cc_code = Auth::user()->cc_code ?? null;
            $this->submission->created_by_cc_name = Auth::user()->cc_name ?? null;
            $this->submission->created_by_directorate = Auth::user()->directorate ?? null;
            $this->submission->created_by_functional_section = Auth::user()->functional_section ?? null;
        } else {
            $this->submission->updated_by_man_no = Auth::user()->man_no ?? null;
            $this->submission->updated_by_name = Auth::user()->name ?? null;
            $this->submission->updated_by_bu_code = Auth::user()->bu_code ?? null;
            $this->submission->updated_by_bu_name = Auth::user()->bu_name ?? null;
            $this->submission->updated_by_cc_code = Auth::user()->cc_code ?? null;
            $this->submission->updated_by_cc_name = Auth::user()->cc_name ?? null;
            $this->submission->updated_by_directorate = Auth::user()->directorate ?? null;
            $this->submission->updated_by_functional_section = Auth::user()->functional_section ?? null;
        }

        $this->submission->bu_code = $this->submission->bu_code ?? Auth::user()->bu_code ?? null;
        $this->submission->cc_code = $this->submission->cc_code ?? Auth::user()->cc_code ?? null;
        $this->submission->bu_name = OrganogramMappingView::where('bu_code', $this->submission->bu_code)->value('bu_description') ?? null;
        $this->submission->cc_name = OrganogramMappingView::where('cc_code', $this->submission->cc_code)->value('cc_description') ?? null;

        $this->fundsSources = FundSource::get();
    }

    public function updatedSubmissionQuantity()
    {
//        $this->calculateBudgetAmount();
    }

    public function updatedSubmissionUnitCost()
    {
//        $this->calculateBudgetAmount();
    }

    public function calculateBudgetAmount()
    {
        if ($this->submission->quantity && $this->submission->unit_cost) {
            $this->submission->budget_amount = $this->submission->quantity * $this->submission->unit_cost;
        }
    }

//    public function updatedSelectedArticleCode()
//    {
//        $article = ArticleCombined::where('code_article', trim($this->selectedArticleCode))->first();
//
//        $this->submission->article_code = $article->code_article ?? null;
//        $this->submission->article_description = trim($article->description ?? null);
//
//        $this->submission->code_group = $article->code_group ?? "----";
//        $this->submission->code_group_description = $article->code_group_description ?? "----";
//
//        $this->submission->code_subgroup = $article->code_subgroup ?? "----";
//        $this->submission->code_sub_group_description = $article->code_sub_group_description ?? "----";
//
//        $this->submission->code_class = $article->code_class ?? "----";
//        $this->submission->code_class_description = $article->code_class_description ?? "----";
//
//        $this->submission->price_map = $article->price_map ?? 1;
//        $this->submission->unit_of_measure = $article->unit_of_measure ?? "----";
//    }

    public function updatedSubmissionContractExecutionAt()
    {
        $this->contractDuration();
    }

    public function updatedSubmissionContractCompletionAt()
    {
        $this->contractDuration();
    }

    public function contractDuration()
    {
        if ($this->submission->contract_execution_at && $this->submission->contract_completion_at) {
            $start = Carbon::parse($this->submission->contract_execution_at);
            $end = Carbon::parse($this->submission->contract_completion_at);
            $duration = $start->diffInDays($end);
            $this->submission->contract_duration = $duration;
        } else {
            $this->submission->contract_duration = null;
        }
    }

    public function updatedSubmissionBuCode()
    {
        $this->submission->bu_name = OrganogramMappingView::where('bu_code', $this->submission->bu_code)->value('bu_description') ?? null;
    }

    public function updatedSubmissionCcCode()
    {
        $this->submission->cc_name = OrganogramMappingView::where('cc_code', $this->submission->cc_code)->value('cc_description') ?? null;
    }

    public function render()
    {
        return view('livewire.submission.account.account-form');
    }

    public function submit()
    {
        $this->validate();

        if (!$this->submission->exists){
            $previousQuery = Submission::query()
                ->where('bu_code', $this->submission->bu_code)
                ->where('cc_code', $this->submission->cc_code)
                ->where('account_code', $this->submission->account_code);

            if ($previousQuery->exists()) {
                $this->addError('duplicate', 'A account code record already exists for the bu code and cc code. Please check your entry.');

                return true;
            }
        }


        $this->submission->save();


        return Redirect::route('submission.account.index')
            ->with('message', 'Saved successfully');
    }

    public function delete()
    {
        $this->submission->delete();

        return Redirect::route('submission.account.index')
            ->with('message', 'Deleted successfully');
    }
}
