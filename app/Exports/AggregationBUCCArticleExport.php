<?php

namespace App\Exports;

use App\Models\AggregationBUCCArticleGroup;
use Maatwebsite\Excel\Concerns\FromCollection;

class AggregationBUCCArticleExport implements FromCollection
{
    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        return AggregationBUCCArticleGroup::all();
    }
}
