<?php

namespace App\Http\Livewire\Schedules\SubGroup;

use App\Models\FundSource;
use App\Models\ProcurementMethod;
use App\Models\ScheduleArticle;
use App\Models\ScheduleClass;
use App\Models\ScheduleSubGroup;
use App\Models\ScheduleSubGroupItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Livewire\Component;

class SubGroupForm extends Component
{
    public ScheduleSubGroup $procurementSchedule;
    public ScheduleSubGroupItem $procurementScheduleItem;
    public $procurementScheduleItemSum;

    public $procurementMethods = [];
    public $procurementMethod;
    public $fundsSources = [];

    protected function rules()
    {
        return [
            'procurementScheduleItem.budget_amount' => ['required', 'numeric', 'min:1'],
            'procurementScheduleItem.budget_amount_actual' => ['nullable', 'numeric', 'min:1'],
            'procurementScheduleItem.schedule_level' => ['nullable'],


            'procurementScheduleItem.procurement_method' => ['nullable'],
            'procurementScheduleItem.quarter' => ['nullable'],
            'procurementScheduleItem.funds_source' => ['nullable'],
            'procurementScheduleItem.advertising' => ['nullable'],
            'procurementScheduleItem.tender_close_open' => ['nullable'],
            'procurementScheduleItem.tender_evaluation' => ['nullable'],
            'procurementScheduleItem.committee_approval' => ['nullable'],
            'procurementScheduleItem.contract_clearance_min' => ['nullable'],
            'procurementScheduleItem.award_notification' => ['nullable'],
            'procurementScheduleItem.contract_clearance_attorney' => ['nullable'],
            'procurementScheduleItem.contract_signing' => ['nullable'],
            'procurementScheduleItem.contract_duration' => ['nullable'],
            'procurementScheduleItem.contract_execution' => ['nullable'],
            'procurementScheduleItem.project_completion' => ['nullable'],


            'procurementScheduleItem.procurement_method_actual' => ['nullable'],
            'procurementScheduleItem.quarter_actual' => ['nullable'],
            'procurementScheduleItem.funds_source_actual' => ['nullable'],
            'procurementScheduleItem.advertising_actual' => ['nullable'],
            'procurementScheduleItem.tender_close_open_actual' => ['nullable'],
            'procurementScheduleItem.tender_evaluation_actual' => ['nullable'],
            'procurementScheduleItem.committee_approval_actual' => ['nullable'],
            'procurementScheduleItem.contract_clearance_min_actual' => ['nullable'],
            'procurementScheduleItem.award_notification_actual' => ['nullable'],
            'procurementScheduleItem.contract_clearance_attorney_actual' => ['nullable'],
            'procurementScheduleItem.contract_signing_actual' => ['nullable'],
            'procurementScheduleItem.contract_duration_actual' => ['nullable'],
            'procurementScheduleItem.contract_execution_actual' => ['nullable'],
            'procurementScheduleItem.project_completion_actual' => ['nullable'],


            'procurementScheduleItem.tender_number' => ['nullable'],

            'procurementScheduleItem.created_by_man_no' => ['nullable'],
            'procurementScheduleItem.created_by_name' => ['nullable'],
            'procurementSchedule.created_by_position' => ['nullable'],

            'procurementScheduleItem.updated_by_man_no' => ['nullable'],
            'procurementScheduleItem.updated_by_name' => ['nullable'],
            'procurementScheduleItem.updated_by_position' => ['nullable'],
        ];
    }

    public function updatedProcurementScheduleItemProcurementMethod()
    {
        $this->procurementMethod = ProcurementMethod::find($this->procurementScheduleItem->procurement_method);

        $this->addDates();
    }

    public function updatedProcurementScheduleItemAdvertising()
    {
        $this->addDates();
    }

    public function updatedProcurementScheduleItemTenderCoseOpen()
    {
//        $this->addDates();
    }

    public function updatedProcurementScheduleItemTenderEvaluation()
    {
//        $this->addDates();
    }

    public function updatedProcurementScheduleItemTenderCommitteeApproval()
    {
//        $this->addDates();
    }

    public function updatedProcurementScheduleItemAwardNotification()
    {
//        $this->addDates();
    }

    public function updatedProcurementScheduleItemContractClearanceMin()
    {
//        $this->addDates();
    }

    public function updatedProcurementScheduleItemContractClearanceAttorney()
    {
//        $this->addDates();
    }

    public function updatingProcurementScheduleItemContractSigning()
    {
//        $this->procurementSchedule->contract_execution = Carbon::parse($this->procurementSchedule->contract_signing)->addWeeks(3)->toDateString();
        $this->procurementScheduleItem->contract_execution = Carbon::parse($this->procurementScheduleItem->contract_signing)->addWeeks($this->procurementMethod->contract_signature)->toDateString();
    }


    public function updatedProcurementScheduleItemContractDuration()
    {
        $this->procurementScheduleItem->project_completion = Carbon::parse($this->procurementScheduleItem->contract_execution)->addDays($this->procurementScheduleItem->contract_duration)->toDateString();
    }


    public function addDates()
    {

        $this->validate([
            'procurementScheduleItem.procurement_method' => ['required'],
        ]);

//        $this->procurementMethod = ProcurementMethod::find($this->procurementScheduleItem->procurement_method);

        if ($this->procurementScheduleItem->advertising) {

            $this->procurementScheduleItem->tender_close_open = Carbon::parse($this->procurementScheduleItem->advertising)->addWeeks($this->procurementMethod->floatation)->toDateString();
            $this->procurementScheduleItem->tender_evaluation = Carbon::parse($this->procurementScheduleItem->tender_close_open)->addWeeks($this->procurementMethod->evaluation)->toDateString();
            $this->procurementScheduleItem->committee_approval = Carbon::parse($this->procurementScheduleItem->tender_evaluation)->addWeeks($this->procurementMethod->zpc)->toDateString();
            $this->procurementScheduleItem->award_notification = Carbon::parse($this->procurementScheduleItem->committee_approval)->addWeeks($this->procurementMethod->notify_best_bidder)->toDateString();

            //internal legal
            $this->procurementScheduleItem->contract_clearance_min = Carbon::parse($this->procurementScheduleItem->award_notification)->addWeeks($this->procurementMethod->legal_review)->toDateString();

            $this->procurementScheduleItem->contract_clearance_attorney = Carbon::parse($this->procurementScheduleItem->contract_clearance_min)->addWeeks($this->procurementMethod->ag_clearance)->toDateString();
            $this->procurementScheduleItem->contract_signing = Carbon::parse($this->procurementScheduleItem->contract_clearance_attorney)->addWeeks($this->procurementMethod->contract_finalization)->toDateString();
            $this->procurementScheduleItem->contract_execution = Carbon::parse($this->procurementScheduleItem->contract_signing)->addWeeks($this->procurementMethod->contract_signature)->toDateString();

        }

    }


    public function mount(ScheduleSubGroup $scheduleSubGroup, ScheduleSubGroupItem $scheduleSubGroupItem)
    {

        $this->procurementSchedule = $scheduleSubGroup;

        $this->procurementScheduleItem = $scheduleSubGroupItem ?? new ScheduleSubGroupItem();

        $this->procurementSchedule->schedule_level = "SUB-GROUP";
        $this->procurementScheduleItem->schedule_level = "SUB-GROUP";

        if ($this->procurementScheduleItem->exists) {
            $this->procurementScheduleItem->updated_by_man_no = Auth::user()->man_no ?? null;
            $this->procurementScheduleItem->updated_by_name = Auth::user()->name;
            $this->procurementScheduleItem->updated_by_position = Auth::user()->job_title ?? null;
        } else {
            $this->procurementScheduleItem->created_by_man_no = Auth::user()->man_no ?? null;
            $this->procurementScheduleItem->created_by_name = Auth::user()->name;
            $this->procurementScheduleItem->created_by_position = Auth::user()->job_title ?? null;
        }

        $this->procurementMethods = ProcurementMethod::orderBy('name')->get();
        $this->fundsSources = FundSource::get();
    }

    public function render()
    {
        $dataset = ScheduleSubGroupItem::query()
            ->where('schedule_sub_group_id',$this->procurementSchedule->id)
            ->get();

        $this->procurementScheduleItemSum = ScheduleSubGroupItem::query()
            ->where('schedule_sub_group_id',$this->procurementSchedule->id)
            ->sum('budget_amount') ?? 0;


        $this->procurementScheduleItem->quarter = Carbon::parse($this->procurementScheduleItem->advertising)->quarter;

        return view('livewire.schedules.sub-group.sub-group-form',compact('dataset'));
    }

    public function submit()
    {

        $this->validate();

        $this->validate([
            'procurementScheduleItem.budget_amount' => ['required', 'numeric', 'lte:'.($this->procurementSchedule->budget_amount - $this->procurementScheduleItemSum)],
        ]);

        $this->procurementSchedule->save();

        $this->procurementScheduleItem->code_subgroup = $this->procurementSchedule->code_subgroup;
        $this->procurementScheduleItem->code_sub_group_description = $this->procurementSchedule->code_sub_group_description;
        $this->procurementScheduleItem->code_group = $this->procurementSchedule->code_group;
        $this->procurementScheduleItem->code_group_description = $this->procurementSchedule->code_group_description;

        $this->procurementScheduleItem->schedule_sub_group_id = $this->procurementSchedule->id;


        $this->procurementScheduleItem->save();




        return Redirect::route('schedule.sub-group.show',$this->procurementSchedule)
            ->with('message', 'Saved successfully');


    }
}
