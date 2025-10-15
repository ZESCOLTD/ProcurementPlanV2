<?php

namespace App\Exports;

use App\Models\ScheduleSubGroup;
use Maatwebsite\Excel\Concerns\FromCollection;

class ScheduleSubGroupExport implements FromCollection
{
    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        return ScheduleSubGroup::all();
    }
}
