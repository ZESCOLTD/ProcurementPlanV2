<?php

namespace App\Http\Livewire\Schedules\Class;

use App\Models\ScheduleClass;
use App\Models\ScheduleClassItem;
use Livewire\Component;

class ClassShow extends Component
{

    public ScheduleClass $procurementSchedule;
    public ScheduleClassItem $procurementScheduleItem;
    public $procurementScheduleItemSum;

    public function mount(ScheduleClass $scheduleClass)
    {

        $this->procurementSchedule = $scheduleClass ?? new ScheduleClass();

        $this->procurementScheduleItem = new ScheduleClassItem();

    }

    public function render()
    {
        $dataset = ScheduleClassItem::query()
            ->where('schedule_class_id',$this->procurementSchedule->id)
            ->get();


        $this->procurementScheduleItemSum = ScheduleClassItem::query()
            ->where('schedule_class_id',$this->procurementSchedule->id)
            ->sum('budget_amount') ?? 0;

        return view('livewire.schedules.class.class-show',compact('dataset'));
    }
}
