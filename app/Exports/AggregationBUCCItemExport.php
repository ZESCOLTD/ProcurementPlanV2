<?php

namespace App\Exports;

use App\Models\AggregationBUCCItemGroup;
use Maatwebsite\Excel\Concerns\FromCollection;

class AggregationBUCCItemExport implements FromCollection
{
    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        return AggregationBUCCItemGroup::all();
    }
}
