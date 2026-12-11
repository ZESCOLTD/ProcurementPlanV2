<?php

namespace App\Http\Livewire\AggregationDirectorate\Group;

use App\Http\Livewire\Aggregation\Concerns\ListsAggregation;
use Livewire\Component;
use Livewire\WithPagination;

class GroupIndex extends Component
{
    use WithPagination;
    use ListsAggregation;

    protected function family(): string
    {
        return 'directorate';
    }

    protected function level(): string
    {
        return 'group';
    }
}
