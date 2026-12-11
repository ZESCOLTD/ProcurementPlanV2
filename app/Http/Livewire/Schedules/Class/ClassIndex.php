<?php

namespace App\Http\Livewire\Schedules\Class;

use App\Http\Livewire\Schedules\Concerns\ListsSchedules;
use Livewire\Component;
use Livewire\WithPagination;

class ClassIndex extends Component
{
    use WithPagination;
    use ListsSchedules;

    protected function level(): string
    {
        return 'class';
    }

    protected function viewName(): string
    {
        return 'livewire.schedules.class.class-index';
    }
}
