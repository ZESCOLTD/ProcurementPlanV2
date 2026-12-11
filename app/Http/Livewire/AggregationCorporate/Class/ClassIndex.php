<?php

namespace App\Http\Livewire\AggregationCorporate\Class;

use App\Http\Livewire\Aggregation\Concerns\ListsAggregation;
use Livewire\Component;
use Livewire\WithPagination;

class ClassIndex extends Component
{
    use WithPagination;
    use ListsAggregation;

    protected function family(): string
    {
        return 'corporate';
    }

    protected function level(): string
    {
        return 'class';
    }
}
