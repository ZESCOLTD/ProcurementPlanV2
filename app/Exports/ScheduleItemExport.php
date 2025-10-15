<?php

namespace App\Exports;

use App\Models\ScheduleItem;
use Maatwebsite\Excel\Concerns\FromCollection;

class ScheduleItemExport implements FromCollection
{
    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        return ScheduleItem::all();
    }
}
