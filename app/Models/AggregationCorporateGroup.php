<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AggregationCorporateGroup extends Model
{
    use SoftDeletes;
    protected $table = "aggregation_corporate_groups";
}
