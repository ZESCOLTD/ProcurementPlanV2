<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ImportRun extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'type','original_name','disk','path','status',
        'processed_rows','success_rows','failed_rows',
        'errors','exception',
    ];

    protected $casts = [
        'errors' => 'array',
    ];

}
