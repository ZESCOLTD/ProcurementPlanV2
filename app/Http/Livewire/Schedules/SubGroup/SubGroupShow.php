<?php

namespace App\Http\Livewire\Schedules\SubGroup;

use App\Models\FundSource;
use App\Models\ProcurementMethod;
use App\Models\ScheduleSubGroup;
use App\Models\ScheduleSubGroupItem;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class SubGroupShow extends Component
{
    public ScheduleSubGroup $procurementSchedule;
    public ScheduleSubGroupItem $procurementScheduleItem;
    public $procurementScheduleItemSum;

    public function mount(ScheduleSubGroup $scheduleSubGroup)
    {

        $this->procurementSchedule = $scheduleSubGroup ?? new ScheduleSubGroup();

        $this->procurementScheduleItem = new ScheduleSubGroupItem();

    }

    public function render()
    {
        $dataset = ScheduleSubGroupItem::query()
            ->where('schedule_sub_group_id',$this->procurementSchedule->id)
            ->get();



        $this->procurementScheduleItemSum = ScheduleSubGroupItem::query()
            ->where('schedule_sub_group_id',$this->procurementSchedule->id)
            ->sum('budget_amount') ?? 0;

        return view('livewire.schedules.sub-group.sub-group-show',compact('dataset'));
    }
}
