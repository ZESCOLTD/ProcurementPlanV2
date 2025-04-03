<?php

namespace App\Models\BudgetSystem;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ArticleCombined extends Model
{
    protected $connection = 'budget_system';
    protected $table  = 'ARTICLES_COMBINED_VIEW';
}
