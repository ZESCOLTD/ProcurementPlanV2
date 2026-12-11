<?php

namespace App\Http\Livewire\Schedules\Article;

use App\Http\Livewire\Schedules\Concerns\ListsSchedules;
use Livewire\Component;
use Livewire\WithPagination;

class ArticleIndex extends Component
{
    use WithPagination;
    use ListsSchedules;

    protected function level(): string
    {
        return 'article';
    }

    protected function viewName(): string
    {
        return 'livewire.schedules.article.article-index';
    }
}
