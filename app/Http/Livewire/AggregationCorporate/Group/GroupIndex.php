<?php

namespace App\Http\Livewire\AggregationCorporate\Group;

use App\Http\Livewire\AggregationCorporate\Concerns\ListsCorporateAggregation;
use Livewire\Component;
use Livewire\WithPagination;

class GroupIndex extends Component
{
    use WithPagination;
    use ListsCorporateAggregation;

    protected function level(): string
    {
        return 'group';
    }
}
