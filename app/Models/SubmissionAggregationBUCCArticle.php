<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SubmissionAggregationBUCCArticle extends Model
{
    use SoftDeletes;

    protected $table = 'submission_aggregation_bu_cc_articles';
}
