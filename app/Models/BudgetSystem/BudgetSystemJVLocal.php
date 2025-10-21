<?php

namespace App\Models\BudgetSystem;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BudgetSystemJVLocal extends Model
{
    protected $connection = 'budget_system';
    protected $table = "JV_LOCAL";
}
