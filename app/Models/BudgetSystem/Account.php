<?php

namespace App\Models\BudgetSystem;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Account extends Model
{
    use SoftDeletes;
    protected $connection = 'budget_system';

    public $incrementing = false;
    public $timestamps = false;

    protected $primaryKey = ['code_article'];
}
