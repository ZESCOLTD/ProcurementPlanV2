<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AggregationBUCCArticle extends Model
{
    use SoftDeletes;

    protected $table = 'aggregation_bucc_articles';
}
