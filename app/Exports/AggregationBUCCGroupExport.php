<?php

namespace App\Exports;

use App\Models\AggregationBUCCGroup;
use Maatwebsite\Excel\Concerns\FromCollection;

class AggregationBUCCGroupExport implements FromCollection
{
    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        return AggregationBUCCGroup::all();
    }
}
