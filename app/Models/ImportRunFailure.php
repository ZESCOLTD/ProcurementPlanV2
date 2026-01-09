<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ImportRunFailure extends Model
{
    use SoftDeletes;
    protected $guarded = [];

    protected $casts = [
        'errors' => 'array',
        'values' => 'array',
    ];

    public function run()
    {
        return $this->belongsTo(ImportRun::class, 'import_run_id');
    }
}
