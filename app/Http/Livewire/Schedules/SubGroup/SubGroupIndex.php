<?php

namespace App\Http\Livewire\Schedules\SubGroup;

use App\Http\Livewire\Schedules\Concerns\ListsSchedules;
use Livewire\Component;
use Livewire\WithPagination;

class SubGroupIndex extends Component
{
    use WithPagination;
    use ListsSchedules;

    protected function level(): string
    {
        return 'subgroup';
    }

    protected function viewName(): string
    {
        return 'livewire.schedules.sub-group.sub-group-index';
    }
}
