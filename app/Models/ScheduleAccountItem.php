<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ScheduleAccountItem extends Model
{
    use SoftDeletes;
    protected $guarded = [];

    protected $casts = [
        'advertising' => 'date:Y-m-d',
        'tender_close_open' => 'date:Y-m-d',
        'tender_evaluation' => 'date:Y-m-d',
        'committee_approval' => 'date:Y-m-d',
        'contract_clearance_min' => 'date:Y-m-d',
        'award_notification' => 'date:Y-m-d',
        'contract_clearance_attorney' => 'date:Y-m-d',
        'contract_signing' => 'date:Y-m-d',
        'contract_execution' => 'date:Y-m-d',
        'project_completion' => 'date:Y-m-d',
    ];

    public function procurementMethod()
    {
        return $this->belongsTo(ProcurementMethod::class,'procurement_method','id');
    }
}
