<?php

namespace App\Http\Livewire\AggregationDirectorate\Project;

use App\Http\Livewire\Aggregation\Concerns\ListsAggregation;
use Livewire\Component;
use Livewire\WithPagination;

class ProjectIndex extends Component
{
    use WithPagination;
    use ListsAggregation;

    protected function family(): string
    {
        return 'directorate';
    }

    protected function level(): string
    {
        return 'project';
    }
}
