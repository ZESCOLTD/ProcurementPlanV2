<?php

namespace App\Models\BudgetSystem;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BudgetSystemTransactions extends Model
{
    use SoftDeletes;
    protected $guarded = [];
}
