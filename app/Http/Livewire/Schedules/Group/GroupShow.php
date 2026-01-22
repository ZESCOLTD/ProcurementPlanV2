<?php

namespace App\Http\Livewire\Schedules\Group;

use App\Models\ScheduleGroup;
use App\Models\ScheduleGroupItem;
use Livewire\Component;

class GroupShow extends Component
{
    public ScheduleGroup $procurementSchedule;
    public ScheduleGroupItem $procurementScheduleItem;
    public $procurementScheduleItemSum;

    public function mount(ScheduleGroup $scheduleGroup)
    {

        $this->procurementSchedule = $scheduleGroup ?? new ScheduleSGroup();

        $this->procurementScheduleItem = new ScheduleGroupItem();

    }
    public function render()
    {
        $dataset = ScheduleGroupItem::query()
            ->where('schedule_group_id',$this->procurementSchedule->id)
            ->get();


        $this->procurementScheduleItemSum = ScheduleGroupItem::query()
            ->where('schedule_group_id',$this->procurementSchedule->id)
            ->sum('budget_amount') ?? 0;

        return view('livewire.schedules.group.group-show',compact('dataset'));
    }
}
