<?php

namespace App\Http\Livewire\AggregationCorporate\Class;

use App\Http\Livewire\AggregationCorporate\Concerns\ListsCorporateAggregation;
use Livewire\Component;
use Livewire\WithPagination;

class ClassIndex extends Component
{
    use WithPagination;
    use ListsCorporateAggregation;

    protected function level(): string
    {
        return 'class';
    }
}
