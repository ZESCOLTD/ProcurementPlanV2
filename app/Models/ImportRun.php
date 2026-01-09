<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ImportRun extends Model
{
    use SoftDeletes;
    protected $guarded = [];

    protected $casts = [
        'errors' => 'array',
    ];

    // ImportRun.php
    public function failures()
    {
        return $this->hasMany(ImportRunFailure::class);
    }

}
