<?php

namespace App\Http\Livewire\AggregationDirectorate\Item;

use App\Http\Livewire\Aggregation\Concerns\ListsAggregation;
use Livewire\Component;
use Livewire\WithPagination;

class ItemIndex extends Component
{
    use WithPagination;
    use ListsAggregation;

    protected function family(): string
    {
        return 'directorate';
    }

    protected function level(): string
    {
        return 'item';
    }
}
