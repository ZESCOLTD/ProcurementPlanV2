<?php

namespace App\Exports;

use App\Models\AggregationBUCCSubGroup;
use Maatwebsite\Excel\Concerns\FromCollection;

class AggregationBUCCSubGroupExport implements FromCollection
{
    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        return AggregationBUCCSubGroup::all();
    }
}
