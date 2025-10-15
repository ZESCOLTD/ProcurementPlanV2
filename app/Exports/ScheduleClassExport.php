<?php

namespace App\Exports;

use App\Models\ScheduleClass;
use Maatwebsite\Excel\Concerns\FromCollection;

class ScheduleClassExport implements FromCollection
{
    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        return ScheduleClass::all();
    }
}
