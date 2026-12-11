<?php

namespace App\Http\Livewire\AggregationBUCC\Article;

use App\Http\Livewire\Aggregation\Concerns\ListsAggregation;
use Livewire\Component;
use Livewire\WithPagination;

class ArticleIndex extends Component
{
    use WithPagination;
    use ListsAggregation;

    protected function family(): string
    {
        return 'bucc';
    }

    protected function level(): string
    {
        return 'article';
    }
}
