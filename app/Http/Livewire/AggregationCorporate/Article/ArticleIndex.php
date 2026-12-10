<?php

namespace App\Http\Livewire\AggregationCorporate\Article;

use App\Http\Livewire\AggregationCorporate\Concerns\ListsCorporateAggregation;
use Livewire\Component;
use Livewire\WithPagination;

class ArticleIndex extends Component
{
    use WithPagination;
    use ListsCorporateAggregation;

    protected function level(): string
    {
        return 'article';
    }
}
