<?php

namespace App\Exports;

use App\Models\ScheduleArticle;
use Maatwebsite\Excel\Concerns\FromCollection;

class ScheduleArticleExport implements FromCollection
{
    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        return ScheduleArticle::all();
    }
}
