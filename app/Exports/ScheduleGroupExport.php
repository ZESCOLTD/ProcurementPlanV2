<?php

namespace App\Exports;

use App\Models\ScheduleGroup;
use Maatwebsite\Excel\Concerns\FromCollection;

class ScheduleGroupExport implements FromCollection
{
    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        return ScheduleGroup::all();
    }
}
