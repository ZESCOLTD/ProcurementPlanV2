<?php

namespace App\Exports;

use App\Models\AggregationBUCCClassGroup;
use Maatwebsite\Excel\Concerns\FromCollection;

class AggregationBUCCClassExport implements FromCollection
{
    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        return AggregationBUCCClassGroup::all();
    }
}
