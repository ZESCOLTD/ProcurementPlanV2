<?php

namespace App\Http\Livewire\Schedules\Group;

use App\Http\Livewire\Schedules\Concerns\ListsSchedules;
use Livewire\Component;
use Livewire\WithPagination;

class GroupIndex extends Component
{
    use WithPagination;
    use ListsSchedules;

    protected function level(): string
    {
        return 'group';
    }

    protected function viewName(): string
    {
        return 'livewire.schedules.group.group-index';
    }
}
