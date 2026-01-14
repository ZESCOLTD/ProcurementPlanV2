<?php

namespace App\Http\Livewire\Schedules\Article;

use App\Models\ScheduleArticle;
use App\Models\ScheduleArticleItem;
use Livewire\Component;

class ArticleShow extends Component
{
    public ScheduleArticle $procurementSchedule;
    public ScheduleArticleItem $procurementScheduleItem;
    public $procurementScheduleItemSum;

    public function mount(ScheduleArticle $scheduleArticle)
    {

        $this->procurementSchedule = $scheduleArticle ?? new ScheduleArticle();

        $this->procurementScheduleItem = new ScheduleArticleItem();

    }
    public function render()
    {
        $dataset = ScheduleArticleItem::query()
            ->where('schedule_article_id',$this->procurementSchedule->id)
            ->get();

        $this->procurementScheduleItemSum = ScheduleArticleItem::query()
            ->where('schedule_article_id',$this->procurementSchedule->id)
            ->sum('budget_amount') ?? 0;

        return view('livewire.schedules.article.article-show',compact('dataset'));
    }
}
