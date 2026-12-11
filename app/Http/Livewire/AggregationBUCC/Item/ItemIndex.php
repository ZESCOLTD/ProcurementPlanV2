<?php

namespace App\Http\Livewire\AggregationBUCC\Item;

use App\Http\Livewire\Aggregation\Concerns\ListsAggregation;
use Livewire\Component;
use Livewire\WithPagination;

class ItemIndex extends Component
{
    use WithPagination;
    use ListsAggregation;

    protected function family(): string
    {
        return 'bucc';
    }

    protected function level(): string
    {
        return 'item';
    }
}
