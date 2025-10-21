<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class JVitems extends Model
{
    use SoftDeletes;
    protected $table = "jv_items";
    protected $guarded = [];
}
