<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Submission extends Model
{
    use SoftDeletes;
    protected $guarded = [];

    protected $casts = [
        'tender_advertised_at' => 'date:Y-m-d',
        'contract_execution_at' => 'date:Y-m-d',
        'contract_completion_at' => 'date:Y-m-d',
    ];

    public $incrementing = true;

//    protected $primaryKey = 'id';
//    protected $keyType = 'int';
}
