<?php

namespace App\Http\Livewire\Schedules\Account;

use App\Models\ScheduleAccount;
use App\Models\ScheduleAccountItem;
use App\Models\ScheduleArticle;
use Livewire\Component;

class AccountShow extends Component
{
    public ScheduleAccount $procurementSchedule;
    public ScheduleAccountItem $procurementScheduleItem;
    public $procurementScheduleItemSum;

    public function mount(ScheduleAccount $scheduleAccount)
    {

        $this->procurementSchedule = $scheduleAccount ?? new ScheduleAccount();

        $this->procurementScheduleItem = new ScheduleAccountItem();

    }
    public function render()
    {
        $dataset = ScheduleAccountItem::query()
            ->where('schedule_account_id',$this->procurementSchedule->id)
            ->get();


        $this->procurementScheduleItemSum = ScheduleAccountItem::query()
            ->where('schedule_account_id',$this->procurementSchedule->id)
            ->sum('budget_amount') ?? 0;

        return view('livewire.schedules.account.account-show',compact('dataset'));
    }
}
