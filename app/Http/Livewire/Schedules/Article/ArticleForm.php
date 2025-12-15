<?php

namespace App\Http\Livewire\Schedules\Article;

use App\Models\FundSource;
use App\Models\ProcurementMethod;
use App\Models\ScheduleArticle;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Livewire\Component;

class ArticleForm extends Component
{
    public $codeGroup;
    public $codeSubGroup;
    public $codeClass;
    public ScheduleArticle $procurementSchedule;

    public $procurementMethods = [];
    public $fundsSources = [];

    protected function rules()
    {
        return [
            'procurementSchedule.schedule_level' => ['nullable'],
            'procurementSchedule.code_group' => ['nullable'],

            'procurementSchedule.procurement_method' => ['nullable'],
            'procurementSchedule.quarter' => ['required'],
            'procurementSchedule.funds_source' => ['nullable'],
            'procurementSchedule.advertising' => ['nullable'],
            'procurementSchedule.tender_close_open' => ['nullable'],
            'procurementSchedule.tender_evaluation' => ['nullable'],
            'procurementSchedule.committee_approval' => ['nullable'],
            'procurementSchedule.contract_clearance_min' => ['nullable'],
            'procurementSchedule.award_notification' => ['nullable'],
            'procurementSchedule.contract_clearance_attorney' => ['nullable'],
            'procurementSchedule.contract_signing' => ['nullable'],
            'procurementSchedule.contract_duration' => ['nullable'],
            'procurementSchedule.contract_execution' => ['nullable'],
            'procurementSchedule.project_completion' => ['nullable'],


//            'procurementSchedule.procurement_method_actual' => ['nullable'],
//            'procurementSchedule.quarter_actual' => ['required'],
//            'procurementSchedule.funds_source_actual' => ['nullable'],
//            'procurementSchedule.advertising_actual' => ['nullable'],
//            'procurementSchedule.tender_close_open_actual' => ['nullable'],
//            'procurementSchedule.tender_evaluation_actual' => ['nullable'],
//            'procurementSchedule.committee_approval_actual' => ['nullable'],
//            'procurementSchedule.contract_clearance_min_actual' => ['nullable'],
//            'procurementSchedule.award_notification_actual' => ['nullable'],
//            'procurementSchedule.contract_clearance_attorney_actual' => ['nullable'],
//            'procurementSchedule.contract_signing_actual' => ['nullable'],
//            'procurementSchedule.contract_duration_actual' => ['nullable'],
//            'procurementSchedule.contract_execution_actual' => ['nullable'],
//            'procurementSchedule.project_completion_actual' => ['nullable'],


            'procurementSchedule.created_by_man_no' => ['nullable'],
            'procurementSchedule.created_by_name' => ['nullable'],
            'procurementSchedule.created_by_position' => ['nullable'],

            'procurementSchedule.updated_by_man_no' => ['nullable'],
            'procurementSchedule.updated_by_name' => ['nullable'],
            'procurementSchedule.updated_by_position' => ['nullable'],
        ];
    }

    public function updatedProcurementScheduleProcurementMethod()
    {
        $this->addDates();
    }

    public function updatedProcurementScheduleAdvertising()
    {
        $this->addDates();
    }

    public function updatedProcurementScheduleTenderCoseOpen()
    {
//        $this->addDates();
    }

    public function updatedProcurementScheduleTenderEvaluation()
    {
//        $this->addDates();
    }

    public function updatedProcurementScheduleTenderCommitteeApproval()
    {
//        $this->addDates();
    }

    public function updatedProcurementScheduleAwardNotification()
    {
//        $this->addDates();
    }

    public function updatedProcurementScheduleContractClearanceMin()
    {
//        $this->addDates();
    }

    public function updatedProcurementScheduleContractClearanceAttorney()
    {
//        $this->addDates();
    }

    public function updatingProcurementScheduleContractSigning()
    {
//        $this->procurementSchedule->contract_execution = Carbon::parse($this->procurementSchedule->contract_signing)->addWeeks(3)->toDateString();
        $this->procurementSchedule->contract_execution = Carbon::parse($this->procurementSchedule->contract_signing)->addWeeks($this->procurementMethod->contract_signature)->toDateString();
    }


    public function updatedProcurementScheduleContractDuration()
    {
        $this->procurementSchedule->project_completion = Carbon::parse($this->procurementSchedule->contract_execution)->addDays($this->procurementSchedule->contract_duration)->toDateString();
    }


    public function addDates()
    {

        $this->validate([
            'procurementSchedule.procurement_method' => ['required'],
        ]);

        $this->procurementMethod = ProcurementMethod::find($this->procurementSchedule->procurement_method);

        if ($this->procurementSchedule->advertising) {


//            if ($this->procurementSchedule->procurement_method == "SB") {
            $this->procurementSchedule->tender_close_open = Carbon::parse($this->procurementSchedule->advertising)->addWeeks($this->procurementMethod->floatation)->toDateString();
            $this->procurementSchedule->tender_evaluation = Carbon::parse($this->procurementSchedule->tender_close_open)->addWeeks($this->procurementMethod->evaluation)->toDateString();
            $this->procurementSchedule->committee_approval = Carbon::parse($this->procurementSchedule->tender_evaluation)->addWeeks($this->procurementMethod->zpc)->toDateString();
            $this->procurementSchedule->award_notification = Carbon::parse($this->procurementSchedule->committee_approval)->addWeeks($this->procurementMethod->notify_best_bidder)->toDateString();

            //internal legal
            $this->procurementSchedule->contract_clearance_min = Carbon::parse($this->procurementSchedule->award_notification)->addWeeks($this->procurementMethod->legal_review)->toDateString();

            $this->procurementSchedule->contract_clearance_attorney = Carbon::parse($this->procurementSchedule->contract_clearance_min)->addWeeks($this->procurementMethod->ag_clearance)->toDateString();
            $this->procurementSchedule->contract_signing = Carbon::parse($this->procurementSchedule->contract_clearance_attorney)->addWeeks($this->procurementMethod->contract_finalization)->toDateString();
            $this->procurementSchedule->contract_execution = Carbon::parse($this->procurementSchedule->contract_signing)->addWeeks($this->procurementMethod->contract_signature)->toDateString();
//            } else {
//                $this->procurementSchedule->tender_close_open = Carbon::parse($this->procurementSchedule->advertising)->addWeeks(3)->toDateString();
//                $this->procurementSchedule->tender_evaluation = Carbon::parse($this->procurementSchedule->tender_close_open)->addWeeks(3)->toDateString();
//                $this->procurementSchedule->committee_approval = Carbon::parse($this->procurementSchedule->tender_evaluation)->addWeeks(3)->toDateString();
//                $this->procurementSchedule->contract_clearance_min = Carbon::parse($this->procurementSchedule->committee_approval)->addWeeks(3)->toDateString();
//                $this->procurementSchedule->award_notification = Carbon::parse($this->procurementSchedule->committee_approval)->addDays(10)->toDateString();
//                $this->procurementSchedule->contract_clearance_attorney = Carbon::parse($this->procurementSchedule->award_notification)->addWeeks(4)->toDateString();
//                $this->procurementSchedule->contract_signing = Carbon::parse($this->procurementSchedule->contract_clearance_attorney)->addWeeks(2)->toDateString();
//                $this->procurementSchedule->contract_execution = Carbon::parse($this->procurementSchedule->contract_signing)->addWeeks(3)->toDateString();
//            }
        }

    }


    public function mount(ScheduleArticle $scheduleArticle)
    {

        $this->procurementSchedule = $scheduleArticle ?? new ScheduleArticle();

        $this->procurementSchedule->schedule_level = "ARTICLE";

        if ($this->procurementSchedule->exists) {
            $this->procurementSchedule->updated_by_man_no = Auth::user()->man_no ?? null;
            $this->procurementSchedule->updated_by_name = Auth::user()->name;
            $this->procurementSchedule->updated_by_position = Auth::user()->job_title ?? null;
        }else{
            $this->procurementSchedule->created_by_man_no = Auth::user()->man_no ?? null;
            $this->procurementSchedule->created_by_name = Auth::user()->name;
            $this->procurementSchedule->created_by_position = Auth::user()->job_title ?? null;
        }

        $this->procurementMethods = ProcurementMethod::orderBy('name')->get();
        $this->fundsSources = FundSource::get();
    }

    public function render()
    {
        $this->procurementSchedule->quarter = Carbon::parse($this->procurementSchedule->advertising)->quarter;

        return view('livewire.schedules.article.article-form');
    }


    public function submit()
    {
        $this->validate();

        $this->procurementSchedule->save();


        return Redirect::route('schedule.article.index')
            ->with('message', 'Saved successfully');

    }
}
