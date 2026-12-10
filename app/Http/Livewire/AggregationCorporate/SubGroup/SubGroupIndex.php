<?php

namespace App\Http\Livewire\AggregationCorporate\SubGroup;

use App\Http\Livewire\AggregationCorporate\Concerns\ListsCorporateAggregation;
use Livewire\Component;
use Livewire\WithPagination;

class SubGroupIndex extends Component
{
    use WithPagination;
    use ListsCorporateAggregation;

    protected function level(): string
    {
        return 'subgroup';
    }
}
