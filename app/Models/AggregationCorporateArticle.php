<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AggregationCorporateArticle extends Model
{
    use SoftDeletes;
    protected $table = "aggregation_corporate_articles";
}
