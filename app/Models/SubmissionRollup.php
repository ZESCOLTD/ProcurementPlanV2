<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Rows of a grouped query over submissions (account codes and projects rolled up per plan and unit).
 * The grouped query replaces the table (see Aggregation::rollup()); this model only reads it.
 */
class SubmissionRollup extends Model
{
    protected $table = 'submissions';

    protected $guarded = [];

    public $timestamps = false;
}
